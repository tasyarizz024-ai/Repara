<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\SparePart;
use App\Models\User;
use App\Services\ServiceRequestService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week12DatabaseBatchOneTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate:fresh', ['--force' => true]);
    }

    public function test_fn_hitung_biaya_totals_services_parts_and_latest_discount(): void
    {
        $this->seed(DatabaseSeeder::class);
        $part = $this->createPart();
        $service = Service::query()->firstOrFail();

        $cases = [
            [
                [['item_type' => 'service', 'service_id' => $service->id, 'description' => 'Jasa', 'qty' => 1, 'unit_price' => 100]],
                null,
                '100.00',
            ],
            [
                [['item_type' => 'part', 'spare_part_id' => $part->id, 'description' => 'Komponen', 'qty' => 2, 'unit_price' => 25]],
                null,
                '50.00',
            ],
            [
                [
                    ['item_type' => 'service', 'service_id' => $service->id, 'description' => 'Jasa', 'qty' => 1, 'unit_price' => 100],
                    ['item_type' => 'part', 'spare_part_id' => $part->id, 'description' => 'Komponen', 'qty' => 2, 'unit_price' => 30],
                ],
                '10.00',
                '150.00',
            ],
            [
                [['item_type' => 'service', 'service_id' => $service->id, 'description' => 'Jasa', 'qty' => 1, 'unit_price' => 100]],
                '150.00',
                '0.00',
            ],
            [
                [['item_type' => 'service', 'service_id' => $service->id, 'description' => 'Jasa', 'qty' => 3, 'unit_price' => 75]],
                '25.00',
                '200.00',
            ],
        ];

        foreach ($cases as [$items, $discount, $expected]) {
            $request = $this->createServiceRequest($items);

            if ($discount !== null) {
                DB::table('estimates')->insert([
                    'service_request_id' => $request->id,
                    'created_by' => User::query()->where('email', 'sari@repara.local')->value('id'),
                    'discount_amount' => $discount,
                    'status' => 'draft',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $result = DB::selectOne('SELECT fn_hitung_biaya(?) AS amount', [$request->id]);

            $this->assertSame($expected, (string) $result->amount);
        }
    }

    public function test_sp_setujui_estimasi_reserves_stock_and_records_status_atomically(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $part = $this->createPart(stock: 5);
        $request = $this->createServiceRequest([
            ['item_type' => 'part', 'spare_part_id' => $part->id, 'description' => 'Komponen', 'qty' => 2, 'unit_price' => 40],
        ]);
        $estimateId = $this->createPendingEstimate($request);

        DB::statement('CALL sp_setujui_estimasi(?, ?, @p_code, @p_message)', [$estimateId, $customer->id]);
        $result = DB::selectOne('SELECT @p_code AS code, @p_message AS message');

        $this->assertSame('0', (string) $result->code);
        $this->assertSame('menunggu_dp', $request->fresh()->status);
        $this->assertSame('approved', DB::table('estimates')->where('id', $estimateId)->value('status'));
        $this->assertSame(5, (int) $part->fresh()->stock_qty);
        $this->assertSame(2, (int) $part->fresh()->reserved_qty);
        $this->assertDatabaseHas('stock_reservations', [
            'estimate_id' => $estimateId,
            'spare_part_id' => $part->id,
            'qty' => 2,
            'status' => 'reserved',
        ]);
        $this->assertDatabaseHas('service_status_history', [
            'service_request_id' => $request->id,
            'from_status' => 'menunggu_persetujuan_pelanggan',
            'to_status' => 'menunggu_dp',
            'changed_by' => $customer->id,
        ]);
    }

    public function test_sp_setujui_estimasi_rolls_back_every_change_if_final_history_insert_fails(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $part = $this->createPart(stock: 5);
        $request = $this->createServiceRequest([
            ['item_type' => 'part', 'spare_part_id' => $part->id, 'description' => 'Komponen', 'qty' => 2, 'unit_price' => 40],
        ]);
        $estimateId = $this->createPendingEstimate($request);
        $auditCount = DB::table('audit_logs')->count();

        DB::unprepared("CREATE TRIGGER trg_test_fail_status_history BEFORE INSERT ON service_status_history FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kegagalan uji pada langkah terakhir.'; END");

        try {
            try {
                DB::statement('CALL sp_setujui_estimasi(?, ?, @p_code, @p_message)', [$estimateId, $customer->id]);
                $this->fail('Procedure seharusnya gagal saat menulis riwayat status.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('Kegagalan uji pada langkah terakhir', $exception->getMessage());
            }
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_test_fail_status_history');
        }

        $this->assertSame('menunggu_persetujuan_pelanggan', $request->fresh()->status);
        $this->assertSame('pending', DB::table('estimates')->where('id', $estimateId)->value('status'));
        $this->assertSame(0, (int) $part->fresh()->reserved_qty);
        $this->assertSame(0, DB::table('stock_reservations')->where('estimate_id', $estimateId)->count());
        $this->assertSame($auditCount, DB::table('audit_logs')->count());
        $this->assertSame(0, DB::table('service_status_history')->where('service_request_id', $request->id)->count());
    }

    public function test_audit_triggers_record_direct_inserts_updates_and_deletes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $request = $this->createServiceRequest([
            ['item_type' => 'service', 'service_id' => Service::query()->value('id'), 'description' => 'Jasa', 'qty' => 1, 'unit_price' => 100],
        ]);
        $part = $this->createPart();
        $user = User::factory()->create();

        DB::table('service_requests')->where('id', $request->id)->update(['status' => 'menunggu_dp']);
        DB::table('spare_parts')->where('id', $part->id)->update(['stock_qty' => 8]);
        DB::table('users')->where('id', $user->id)->update(['name' => 'Nama Diubah']);
        DB::table('service_requests')->where('id', $request->id)->delete();
        DB::table('spare_parts')->where('id', $part->id)->delete();
        DB::table('users')->where('id', $user->id)->delete();

        foreach (['service_requests', 'spare_parts', 'users'] as $table) {
            $rowId = match ($table) {
                'service_requests' => $request->id,
                'spare_parts' => $part->id,
                'users' => $user->id,
            };

            $this->assertDatabaseHas('audit_logs', [
                'table_name' => $table,
                'row_id' => $rowId,
                'action' => 'insert',
            ]);
            $this->assertDatabaseHas('audit_logs', ['table_name' => $table, 'action' => 'update']);
            $this->assertDatabaseHas('audit_logs', ['table_name' => $table, 'action' => 'delete']);
        }
    }

    public function test_recursive_category_tree_rejects_cycles_and_owner_inherits_child_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $rootId = $this->createCategory('root', null);
        $childId = $this->createCategory('child', $rootId);
        $leafId = $this->createCategory('leaf', $childId);

        $tree = DB::select('SELECT id, depth FROM v_device_category_tree WHERE id IN (?, ?, ?) ORDER BY depth', [
            $rootId,
            $childId,
            $leafId,
        ]);

        $this->assertSame([0, 1, 2], array_map(static fn (object $row): int => (int) $row->depth, $tree));

        try {
            DB::table('device_categories')->where('id', $rootId)->update(['parent_id' => $leafId]);
            $this->fail('Pembaruan kategori seharusnya ditolak karena membentuk siklus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Kategori tidak boleh membentuk siklus', $exception->getMessage());
        }

        $owner = Role::query()->where('name', 'mitra_pemilik')->firstOrFail();
        $technician = Role::query()->where('name', 'mitra_teknisi')->firstOrFail();
        $ownerUser = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $technicianUser = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $this->assertSame($owner->id, $technician->parent_id);
        $this->assertTrue($ownerUser->hasPermission('orders.diagnose'));
        $this->assertFalse($technicianUser->hasPermission('services.manage'));
        $this->assertFalse(User::query()->where('email', 'budi@repara.local')->firstOrFail()->hasPermission('orders.diagnose'));

        $permissionId = (int) DB::table('permissions')->insertGetId([
            'name' => 'orders.week12_inherited_test',
            'module' => 'orders',
            'description' => 'Izin uji pewarisan peran',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('role_permissions')->insert([
            'role_id' => $technician->id,
            'permission_id' => $permissionId,
            'created_at' => now(),
        ]);
        $this->assertTrue($ownerUser->hasPermission('orders.week12_inherited_test'));

        try {
            DB::table('roles')->where('id', $owner->id)->update(['parent_id' => $technician->id]);
            $this->fail('Pembaruan peran seharusnya ditolak karena membentuk siklus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Hierarki peran tidak boleh membentuk siklus', $exception->getMessage());
        }
    }

    /**
     * @param  array<int, array{item_type: string, description: string, qty: int, unit_price: int|float|string, service_id?: int|null, spare_part_id?: int|null}>  $items
     */
    private function createServiceRequest(array $items): ServiceRequest
    {
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => $model->id,
            'nickname' => 'Perangkat uji',
        ]);

        $request = app(ServiceRequestService::class)->createWithItems(
            $customer->id,
            $organization->id,
            $device->id,
            null,
            'Permintaan servis untuk pengujian Batch 1.',
            $items
        );

        foreach (['diterima', 'diperiksa', 'menunggu_persetujuan_pelanggan'] as $nextStatus) {
            DB::table('service_requests')->where('id', $request->id)->update([
                'status' => $nextStatus,
            ]);
        }

        return $request->fresh('items');
    }

    private function createPart(int $stock = 10): SparePart
    {
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();

        return SparePart::query()->create([
            'organization_id' => $organization->id,
            'sku' => 'TEST-'.uniqid(),
            'name' => 'Komponen uji',
            'stock_qty' => $stock,
            'unit_price' => 25,
        ]);
    }

    private function createPendingEstimate(ServiceRequest $request): int
    {
        return (int) DB::table('estimates')->insertGetId([
            'service_request_id' => $request->id,
            'created_by' => User::query()->where('email', 'sari@repara.local')->value('id'),
            'service_amount' => 0,
            'parts_amount' => 80,
            'discount_amount' => 0,
            'total_amount' => 80,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCategory(string $slug, ?int $parentId): int
    {
        return (int) DB::table('device_categories')->insertGetId([
            'parent_id' => $parentId,
            'name' => ucfirst($slug),
            'slug' => 'batch1-'.$slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
