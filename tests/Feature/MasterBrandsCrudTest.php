<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterBrandsCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_roles_cannot_access_admin_brands(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('admin.brands.index'))->assertRedirect(route('login'));

        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $this->actingAs($customer)
            ->get(route('admin.brands.index'))
            ->assertForbidden();

        $technician = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $this->actingAs($technician)
            ->post(route('admin.brands.store'), ['name' => 'Acer'])
            ->assertForbidden();
    }

    public function test_admin_can_list_search_create_update_and_delete_brands(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.brands.index', ['q' => 'ASUS']))
            ->assertOk()
            ->assertSee('ASUS');

        $this->actingAs($admin)
            ->post(route('admin.brands.store'), ['name' => 'Acer'])
            ->assertRedirect(route('admin.brands.index'));
        $this->assertDatabaseHas('brands', ['name' => 'Acer', 'slug' => 'acer']);

        $acer = Brand::query()->where('slug', 'acer')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.brands.update', $acer), ['name' => 'Acer Indonesia'])
            ->assertRedirect(route('admin.brands.index'));
        $this->assertDatabaseHas('brands', ['id' => $acer->id, 'name' => 'Acer Indonesia']);

        $this->actingAs($admin)
            ->delete(route('admin.brands.destroy', $acer))
            ->assertRedirect(route('admin.brands.index'));
        $this->assertSoftDeleted('brands', ['id' => $acer->id]);
    }

    public function test_duplicate_brand_name_returns_validation_error(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.brands.store'), ['name' => 'ASUS'])
            ->assertSessionHasErrors('name');
    }
}
