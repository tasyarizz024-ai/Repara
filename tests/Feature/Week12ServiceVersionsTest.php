<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MasterVersion;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Week12ServiceVersionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_service_updates_create_versions_and_admin_can_restore_one(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $originalPrice = (string) $service->base_price;

        foreach ([400000, 450000, 500000] as $price) {
            $service->update(['base_price' => $price]);
        }

        $versions = MasterVersion::query()
            ->where('service_id', $service->id)
            ->orderBy('version_number')
            ->get();

        $this->assertCount(3, $versions);
        $this->assertSame($originalPrice, (string) $versions[0]->snapshot['base_price']);
        $this->assertSame('400000.00', (string) $versions[1]->snapshot['base_price']);
        $this->assertSame('450000.00', (string) $versions[2]->snapshot['base_price']);

        $this->actingAs($admin)
            ->get(route('admin.services.versions.index', $service))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.2.version_number', 1);

        $this->actingAs($admin)
            ->post(route('admin.services.versions.restore', [$service, $versions[0]]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Versi layanan berhasil dipulihkan.');

        $this->assertSame($originalPrice, (string) $service->fresh()->base_price);
        $this->assertSame(4, MasterVersion::query()->where('service_id', $service->id)->count());
    }

    public function test_non_admin_cannot_read_or_restore_service_versions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $service->update(['base_price' => 400000]);
        $version = MasterVersion::query()->where('service_id', $service->id)->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.services.versions.index', $service))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.services.versions.restore', [$service, $version]))
            ->assertForbidden();
    }

    public function test_version_cannot_be_restored_to_a_different_service(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $services = Service::query()->limit(2)->get();
        $this->assertCount(2, $services);
        $services[0]->update(['base_price' => 400000]);
        $version = MasterVersion::query()->where('service_id', $services[0]->id)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.services.versions.restore', [$services[1], $version]))
            ->assertNotFound();
    }
}
