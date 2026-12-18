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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Week12ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_joined_report_filters_dates_and_is_scoped_to_organization(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $otherOrganization = Organization::query()->where('slug', 'lampung-gadget-care')->firstOrFail();
        $device = $this->createDevice($customer);
        $inRange = $this->createRequest($customer, $organization, $device, '2026-12-10', 100000);
        $this->createRequest($customer, $organization, $device, '2026-11-30', 25000);
        $this->createRequest($customer, $otherOrganization, $device, '2026-12-11', 900000);

        $this->actingAs($owner)
            ->getJson('/api/v1/reports/service-requests?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.service_request_id', $inRange->id)
            ->assertJsonPath('data.0.customer_name', $customer->name)
            ->assertJsonPath('data.0.organization_name', $organization->name)
            ->assertJsonPath('data.0.item_count', 1)
            ->assertJsonPath('data.0.item_subtotal', '100000.00');

        $this->actingAs($owner)
            ->getJson('/api/v1/reports/service-requests?from=2026-12-20&to=2026-12-01')
            ->assertUnprocessable();

        $this->actingAs($customer)
            ->getJson('/api/v1/reports/service-requests?from=2026-12-01&to=2026-12-31')
            ->assertForbidden();
    }

    public function test_dashboard_views_recap_and_rankings_update_when_data_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $orgOne = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $orgTwo = Organization::query()->where('slug', 'lampung-gadget-care')->firstOrFail();
        $device = $this->createDevice($customer);
        $first = $this->createRequest($customer, $orgOne, $device, '2026-12-10', 100000, 'menunggu_persetujuan_pelanggan');
        $this->createRequest($customer, $orgOne, $device, '2026-12-12', 50000, 'diajukan');
        $this->createRequest($customer, $orgTwo, $device, '2026-12-11', 25000, 'diajukan');

        $this->actingAs($admin)
            ->getJson('/api/v1/reports/dashboard?month=2026-12')
            ->assertOk()
            ->assertJsonCount(3, 'recaps')
            ->assertJsonCount(2, 'rankings')
            ->assertJsonPath('rankings.0.organization_id', $orgOne->id)
            ->assertJsonPath('rankings.0.total_requests', 2);

        DB::table('service_requests')->where('id', $first->id)->update([
            'status' => 'ditolak_pelanggan',
            'total_amount' => 1000000,
        ]);

        $this->actingAs($admin)
            ->getJson('/api/v1/reports/dashboard?month=2026-12')
            ->assertOk()
            ->assertJsonCount(3, 'recaps')
            ->assertJsonPath('rankings.0.organization_id', $orgOne->id)
            ->assertJsonPath('rankings.0.total_amount', '1050000.00');
    }

    private function createDevice(User $customer): Device
    {
        return Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => DeviceModel::query()->value('id'),
            'nickname' => 'Perangkat laporan',
        ]);
    }

    private function createRequest(
        User $customer,
        Organization $organization,
        Device $device,
        string $createdAt,
        int $amount,
        string $status = 'diajukan'
    ): ServiceRequest {
        $requestId = DB::table('service_requests')->insertGetId([
            'doc_no' => 'REPORT-'.Str::lower(Str::random(16)),
            'customer_id' => $customer->id,
            'organization_id' => $organization->id,
            'device_id' => $device->id,
            'status' => $status,
            'complaint' => 'Permintaan untuk pengujian laporan.',
            'total_amount' => $amount,
            'created_at' => $createdAt.' 12:00:00',
            'updated_at' => $createdAt.' 12:00:00',
        ]);

        DB::table('service_request_items')->insert([
            'service_request_id' => $requestId,
            'item_type' => 'service',
            'description' => 'Layanan laporan',
            'qty' => 1,
            'unit_price' => $amount,
            'subtotal' => $amount,
            'created_at' => $createdAt.' 12:00:00',
            'updated_at' => $createdAt.' 12:00:00',
        ]);

        return ServiceRequest::query()->findOrFail($requestId);
    }
}
