<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week14Batch1AccessAndDbRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_layered_db_accounts_enforce_least_privilege_and_append_only_audit(): void
    {
        $this->seed(DatabaseSeeder::class);

        Config::set('database.connections.report.database', 'repara_test');
        Config::set('database.connections.report.username', 'repara_report');
        Config::set('database.connections.report.password', 'ReparaReport#2026');
        DB::purge('report');

        Config::set('database.connections.audit.database', 'repara_test');
        Config::set('database.connections.audit.username', 'repara_audit');
        Config::set('database.connections.audit.password', 'ReparaAudit#2026');
        DB::purge('audit');

        // repara_report bisa SELECT pada view
        $rows = DB::connection('report')->table('v_customer_orders')->get();
        $this->assertNotNull($rows);

        // repara_report ditolak saat mencoba INSERT
        try {
            DB::connection('report')->table('brands')->insert([
                'name' => 'Ilegal',
                'slug' => 'ilegal',
            ]);
            $this->fail('repara_report seharusnya ditolak melakukan INSERT.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('INSERT command denied', $e->getMessage());
        }

        // repara_audit bisa INSERT ke audit_logs
        DB::connection('audit')->table('audit_logs')->insert([
            'action' => 'insert',
            'table_name' => 'brands',
            'row_id' => 1,
            'new_values' => json_encode(['name' => 'ASUS']),
            'created_at' => now(),
        ]);

        // repara_audit ditolak saat mencoba UPDATE atau DELETE audit_logs
        try {
            DB::connection('audit')->table('audit_logs')->update(['action' => 'tampered']);
            $this->fail('repara_audit seharusnya ditolak melakukan UPDATE.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('UPDATE command denied', $e->getMessage());
        }

        try {
            DB::connection('audit')->table('audit_logs')->delete();
            $this->fail('repara_audit seharusnya ditolak melakukan DELETE.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('DELETE command denied', $e->getMessage());
        }
    }

    public function test_role_permission_matrix_and_temporary_role_expiry(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $tech = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        // Matriks positif & negatif
        $this->assertTrue($customer->hasPermission('orders.create'));
        $this->assertFalse($customer->hasPermission('orders.diagnose'));
        $this->assertFalse($customer->hasPermission('master.manage'));

        $this->assertTrue($tech->hasPermission('orders.diagnose'));
        $this->assertFalse($tech->hasPermission('orders.approve_high_estimate'));

        $this->assertTrue($owner->hasPermission('orders.approve_high_estimate'));
        $this->assertFalse($owner->hasPermission('admin.verify_partner'));

        $this->assertTrue($admin->hasPermission('master.manage'));
        $this->assertTrue($admin->hasPermission('admin.view_audit'));

        // Hak sementara dengan valid_until (#21)
        $ownerRole = Role::query()->where('name', 'mitra_pemilik')->firstOrFail();
        $tech->roles()->attach($ownerRole->id, [
            'assigned_by' => $owner->id,
            'valid_until' => now()->addHour(),
        ]);

        $this->assertTrue($tech->fresh()->hasPermission('orders.approve_high_estimate'));

        DB::table('user_roles')
            ->where('user_id', $tech->id)
            ->where('role_id', $ownerRole->id)
            ->update(['valid_until' => now()->subMinute()]);

        $this->assertFalse($tech->fresh()->hasPermission('orders.approve_high_estimate'));
    }

    public function test_multi_organization_isolation_and_layered_views(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $orgSari = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $orgGadget = Organization::query()->where('slug', 'lampung-gadget-care')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        $orderGadget = ServiceRequest::query()->create([
            'doc_no' => 'RPR-ORG-002',
            'customer_id' => $budi->id,
            'organization_id' => $orgGadget->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Layar retak di organisasi lain',
            'total_amount' => 300000,
        ]);

        // Sari (mitra_pemilik sari-service) tidak boleh melihat pesanan organisasi lain
        $this->actingAs($sari)
            ->getJson("/api/v1/service-requests/{$orderGadget->id}")
            ->assertStatus(403);

        // View berlapis menampilkan kolom sesuai peran
        $customerRow = DB::table('v_customer_orders')->where('doc_no', 'RPR-ORG-002')->first();
        $partnerRow = DB::table('v_partner_orders')->where('doc_no', 'RPR-ORG-002')->first();

        $this->assertSame('Lampung Gadget Care', $customerRow->organization_name);
        $this->assertSame('Budi Santoso', $partnerRow->customer_name);
        $this->assertSame($orgSari->id, $sari->organization_id);
    }
}
