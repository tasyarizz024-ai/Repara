<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_week_10_core_tables_exist_after_migration(): void
    {
        $expectedTables = [
            'organizations',
            'users',
            'roles',
            'permissions',
            'role_permissions',
            'user_roles',
            'device_categories',
            'brands',
            'device_models',
            'devices',
            'problem_types',
            'services',
            'ai_call_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} harus ada.");
        }
    }

    public function test_seeders_populate_roles_and_master_catalog(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'pelanggan']);
        $this->assertDatabaseHas('roles', ['name' => 'mitra_teknisi']);
        $this->assertDatabaseHas('roles', ['name' => 'mitra_pemilik']);
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('brands', ['slug' => 'asus']);
        $this->assertDatabaseHas('organizations', ['slug' => 'sari-service']);
    }

    public function test_foreign_key_rejects_child_without_parent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $userId = DB::table('users')->where('email', 'budi@repara.local')->value('id');

        $this->expectException(QueryException::class);

        DB::table('devices')->insert([
            'user_id' => $userId,
            'model_id' => 999999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_on_delete_restrict_prevents_deleting_organization_with_services(): void
    {
        $this->seed(DatabaseSeeder::class);
        $orgId = DB::table('organizations')->where('slug', 'sari-service')->value('id');

        $this->expectException(QueryException::class);

        DB::table('organizations')->where('id', $orgId)->delete();
    }

    public function test_check_constraint_rejects_negative_service_price(): void
    {
        $this->seed(DatabaseSeeder::class);
        $orgId = DB::table('organizations')->where('slug', 'sari-service')->value('id');
        $problemId = DB::table('problem_types')->where('code', 'LPT-MATI')->value('id');

        $this->expectException(QueryException::class);

        DB::table('services')->insert([
            'organization_id' => $orgId,
            'problem_type_id' => $problemId,
            'name' => 'Layanan Harga Negatif',
            'base_price' => -5000,
            'estimated_duration_hours' => 12,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_check_constraint_rejects_invalid_problem_severity(): void
    {
        $this->seed(DatabaseSeeder::class);
        $catId = DB::table('device_categories')->where('slug', 'laptop')->value('id');

        $this->expectException(QueryException::class);

        DB::table('problem_types')->insert([
            'category_id' => $catId,
            'code' => 'LPT-INVALID',
            'name' => 'Kerusakan Tidak Sah',
            'severity_level' => 9,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_check_constraint_rejects_invalid_ai_log_status(): void
    {
        $this->expectException(QueryException::class);

        DB::table('ai_call_logs')->insert([
            'feature_code' => 'troubleshoot',
            'provider' => 'fake',
            'model' => 'fake-1',
            'masked_prompt' => 'Laptop mati',
            'status' => 'unknown_status',
            'created_at' => now(),
        ]);
    }
}
