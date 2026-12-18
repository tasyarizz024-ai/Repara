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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Week12OrganizationDataScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_and_partner_organizations_only_read_permitted_requests(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $partnerOne = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $organizationOne = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $organizationTwo = Organization::query()->where('slug', 'lampung-gadget-care')->firstOrFail();
        $partnerTwo = User::query()->create([
            'organization_id' => $organizationTwo->id,
            'name' => 'Pemilik Mitra Kedua',
            'email' => 'pemilik-dua@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => $model->id,
            'nickname' => 'Perangkat lintas mitra',
        ]);
        $requestOne = $this->createRequest($customer, $organizationOne, $device);
        $requestTwo = $this->createRequest($customer, $organizationTwo, $device);

        $this->actingAs($partnerOne)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $requestOne->id);

        $this->actingAs($partnerTwo)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $requestTwo->id);

        $this->actingAs($partnerOne)
            ->getJson('/api/v1/service-requests/'.$requestTwo->id)
            ->assertForbidden();

        $this->actingAs($customer)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $otherCustomer = User::query()->create([
            'name' => 'Pelanggan Lain',
            'email' => 'pelanggan-lain@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $otherDevice = Device::query()->create([
            'user_id' => $otherCustomer->id,
            'model_id' => $model->id,
            'nickname' => 'Perangkat pelanggan lain',
        ]);
        $otherRequest = $this->createRequest($otherCustomer, $organizationOne, $otherDevice);

        $this->actingAs($customer)
            ->getJson('/api/v1/service-requests/'.$otherRequest->id)
            ->assertForbidden();

        $this->actingAs($partnerOne)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_with_audit_permission_can_view_requests_across_organizations(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $device = Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => DeviceModel::query()->value('id'),
            'nickname' => 'Perangkat admin',
        ]);
        $serviceRequest = $this->createRequest($customer, $organization, $device);

        $this->actingAs($admin)
            ->getJson('/api/v1/service-requests/'.$serviceRequest->id)
            ->assertOk();
    }

    public function test_technicians_only_see_assigned_requests_and_assignment_cannot_cross_organizations(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $technician = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $device = Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => DeviceModel::query()->value('id'),
            'nickname' => 'Perangkat penugasan',
        ]);
        $assignedRequest = $this->createRequest($customer, $organization, $device);
        $unassignedRequest = $this->createRequest($customer, $organization, $device);

        DB::table('service_request_assignments')->insert([
            'organization_id' => $organization->id,
            'service_request_id' => $assignedRequest->id,
            'technician_id' => $technician->id,
            'assigned_by' => $owner->id,
            'assigned_at' => now(),
        ]);

        $secondTechnician = User::query()->create([
            'organization_id' => $organization->id,
            'name' => 'Teknisi Kedua',
            'email' => 'teknisi-kedua@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $technicianRole = Role::query()->where('name', 'mitra_teknisi')->firstOrFail();
        $secondTechnician->roles()->attach($technicianRole->id);
        DB::table('service_request_assignments')->insert([
            'organization_id' => $organization->id,
            'service_request_id' => $assignedRequest->id,
            'technician_id' => $secondTechnician->id,
            'assigned_by' => $owner->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($technician)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assignedRequest->id);

        $this->actingAs($technician)
            ->getJson('/api/v1/service-requests/'.$assignedRequest->id)
            ->assertOk();

        $this->actingAs($technician)
            ->getJson('/api/v1/service-requests/'.$unassignedRequest->id)
            ->assertForbidden();

        $this->actingAs($secondTechnician)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assignedRequest->id);

        $this->actingAs($owner)
            ->getJson('/api/v1/service-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $otherOrganization = Organization::query()->where('slug', 'lampung-gadget-care')->firstOrFail();
        try {
            DB::table('service_request_assignments')->insert([
                'organization_id' => $otherOrganization->id,
                'service_request_id' => $assignedRequest->id,
                'technician_id' => $technician->id,
                'assigned_by' => $owner->id,
                'assigned_at' => now(),
            ]);
            $this->fail('Assignment lintas organisasi seharusnya ditolak database.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Penugasan harus memakai teknisi', $exception->getMessage());
        }

        $unaffiliatedTechnician = User::query()->create([
            'name' => 'Teknisi Tanpa Organisasi',
            'email' => 'teknisi-tanpa-org@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $unaffiliatedTechnician->roles()->attach($technicianRole->id);

        try {
            DB::table('service_request_assignments')->insert([
                'organization_id' => $organization->id,
                'service_request_id' => $assignedRequest->id,
                'technician_id' => $unaffiliatedTechnician->id,
                'assigned_by' => $owner->id,
                'assigned_at' => now(),
            ]);
            $this->fail('Teknisi tanpa organisasi seharusnya tidak dapat menerima penugasan.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Penugasan harus memakai teknisi', $exception->getMessage());
        }
    }

    private function createRequest(User $customer, Organization $organization, Device $device): ServiceRequest
    {
        $requestId = DB::table('service_requests')->insertGetId([
            'doc_no' => 'TEST-'.Str::lower(Str::random(16)),
            'customer_id' => $customer->id,
            'organization_id' => $organization->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Uji pembatasan data tenant.',
            'total_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('service_request_items')->insert([
            'service_request_id' => $requestId,
            'item_type' => 'service',
            'description' => 'Pemeriksaan',
            'qty' => 1,
            'unit_price' => 50000,
            'subtotal' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ServiceRequest::query()->findOrFail($requestId);
    }
}
