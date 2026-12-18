<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\EmailOutbox;
use App\Models\LoginHistory;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\SparePart;
use App\Models\User;
use App\Services\AuditHashChainService;
use App\Services\DataMaskingService;
use App\Services\SecurityAlertService;
use App\Services\StockService;
use App\Services\WeeklyReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class Week15Batch2AuditSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_report_filters_and_hash_chain_detects_tampering(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $chain = app(AuditHashChainService::class);

        $id1 = $chain->append($admin->id, 'insert', 'brands', 1, null, ['name' => 'ASUS']);
        $chain->append($admin->id, 'update', 'brands', 1, ['name' => 'ASUS'], ['name' => 'ASUS Pro']);

        $this->actingAs($admin)
            ->getJson(route('admin.audit-logs.index', ['table_name' => 'brands']))
            ->assertOk();

        $this->actingAs($admin)
            ->getJson(route('admin.audit-logs.verify-chain'))
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('checked', 2);

        // Ubah satu baris lama secara langsung -> rantai hash harus gagal & menunjuk id1
        DB::table('audit_logs')->where('id', $id1)->update(['action' => 'tampered']);

        $this->actingAs($admin)
            ->getJson(route('admin.audit-logs.verify-chain'))
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('broken_id', $id1);
    }

    public function test_security_alert_triggers_on_five_failed_logins_from_same_ip(): void
    {
        $svc = app(SecurityAlertService::class);

        // Aktivitas normal (< 5 gagal) tidak memicu peringatan
        for ($i = 0; $i < 3; $i++) {
            LoginHistory::query()->create([
                'login_identifier' => 'normal@repara.local',
                'ip_address' => '10.0.0.10',
                'result' => 'failed',
                'created_at' => now(),
            ]);
        }
        $this->assertNull($svc->detectBruteForceIp('10.0.0.10'));

        // 5 gagal dari IP sama dalam 10 menit memicu security_alerts
        for ($i = 0; $i < 5; $i++) {
            LoginHistory::query()->create([
                'login_identifier' => 'victim@repara.local',
                'ip_address' => '10.0.0.99',
                'result' => 'failed',
                'created_at' => now(),
            ]);
        }
        $alertId = $svc->detectBruteForceIp('10.0.0.99');
        $this->assertNotNull($alertId);
        $this->assertDatabaseHas('security_alerts', [
            'id' => $alertId,
            'alert_type' => 'brute_force_ip',
            'ip_address' => '10.0.0.99',
        ]);
    }

    public function test_concurrency_for_last_spare_part_allows_one_and_rejects_second(): void
    {
        $this->seed(DatabaseSeeder::class);
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();

        $part = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'CONC-LAST-1',
            'name' => 'IC Power Terakhir',
            'stock_qty' => 1,
            'unit_price' => 250000,
        ]);

        $stockSvc = app(StockService::class);
        // Sesi 1 mengambil stok terakhir
        $stockSvc->recordMovement($part->id, -1, 'out', $owner->id, notes: 'Sesi 1');
        $this->assertSame(0, $part->fresh()->stock_qty);

        // Sesi 2 mencoba mengambil stok yang sama harus ditolak
        $this->expectException(InvalidArgumentException::class);
        $stockSvc->recordMovement($part->id, -1, 'out', $owner->id, notes: 'Sesi 2');
    }

    public function test_weekly_report_queues_emails_only_for_partner_owners(): void
    {
        $this->seed(DatabaseSeeder::class);
        $queued = app(WeeklyReportService::class)->queuePartnerWeeklyReports();

        $this->assertSame(1, $queued);
        $this->assertDatabaseHas('email_outbox', [
            'recipient_email' => 'sari@repara.local',
            'subject' => 'Laporan Mingguan Mitra REPARA',
        ]);
        $this->assertSame(0, EmailOutbox::query()->where('recipient_email', 'budi@repara.local')->count());
    }

    public function test_data_masking_and_personal_data_export_protect_user_privacy(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $budi->forceFill(['phone' => '081234567890'])->save();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);
        ServiceRequest::query()->create([
            'doc_no' => 'RPR-PRIV-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Milik Budi',
            'total_amount' => 100000,
        ]);

        $masking = app(DataMaskingService::class);
        $this->assertSame('0812****7890', $masking->presentPhone($dani, $budi));
        $this->assertSame('081234567890', $masking->presentPhone($admin, $budi));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'action' => 'view_unmasked_phone']);

        $export = $this->actingAs($budi)->getJson(route('account.personal-data.export'));
        $export->assertOk()
            ->assertJsonPath('profile.email', 'budi@repara.local')
            ->assertJsonCount(1, 'service_requests');
        $this->assertDatabaseHas('activity_logs', ['user_id' => $budi->id, 'action' => 'export_personal_data']);
    }
}
