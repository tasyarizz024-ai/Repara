<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealWebPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_to_role_specific_real_dashboards(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('login.attempt'), ['login' => 'budi@repara.local', 'password' => 'Repara#2026'])
            ->assertRedirect(route('customer.dashboard'));
        $this->post(route('logout'));

        $this->post(route('login.attempt'), ['login' => 'sari@repara.local', 'password' => 'Repara#2026'])
            ->assertRedirect(route('partner.dashboard'));
        $this->post(route('logout'));

        $this->post(route('login.attempt'), ['login' => 'rina@repara.local', 'password' => 'Repara#2026'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_portal_pages_work_end_to_end_with_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $this->actingAs($budi)->get(route('customer.dashboard'))->assertOk();
        $this->actingAs($budi)->get(route('customer.devices.index'))->assertOk();
        $this->actingAs($budi)->get(route('customer.ai.index'))->assertOk();
        $this->actingAs($budi)->get(route('customer.orders.create'))->assertOk();

        $this->actingAs($budi)->post(route('customer.devices.store'), [
            'model_id' => $model->id,
            'nickname' => 'Laptop Skripsi',
            'serial_number' => 'SN-REAL-01',
        ])->assertRedirect(route('customer.devices.index'));

        $device = Device::query()->where('user_id', $budi->id)->firstOrFail();

        $this->actingAs($budi)->post(route('customer.orders.store'), [
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'complaint' => 'Layar tidak menyala',
            'idempotency_key' => 'real-web-001',
        ])->assertRedirect();

        $order = ServiceRequest::query()->where('customer_id', $budi->id)->firstOrFail();
        $this->actingAs($budi)->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->doc_no);

        // Pelanggan dilarang membuka portal mitra atau admin
        $this->actingAs($budi)->get(route('partner.dashboard'))->assertForbidden();
        $this->actingAs($budi)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_partner_and_admin_real_portals_work_and_enforce_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $this->actingAs($sari)->get(route('partner.dashboard'))->assertOk();
        $this->actingAs($sari)->get(route('partner.orders.index'))->assertOk();
        $this->actingAs($sari)->get(route('partner.inventory.index'))->assertOk();
        $this->actingAs($sari)->get(route('partner.services.index'))->assertOk();
        $this->actingAs($sari)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit.page'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ai.page'))->assertOk();
        $this->actingAs($admin)->post(route('admin.audit.verify-chain-web'))->assertRedirect(route('admin.audit.page'));
    }
}
