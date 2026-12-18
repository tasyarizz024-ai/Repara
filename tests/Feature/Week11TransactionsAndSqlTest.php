<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\Service;
use App\Models\SparePart;
use App\Models\User;
use App\Services\ServiceRequestService;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class Week11TransactionsAndSqlTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_deleted_brand_can_be_restored_by_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $brand = Brand::query()->where('slug', 'asus')->firstOrFail();

        $this->actingAs($admin)->delete(route('admin.brands.destroy', $brand))->assertRedirect();
        $this->assertSoftDeleted('brands', ['id' => $brand->id]);

        $this->actingAs($admin)
            ->get(route('admin.brands.index'))
            ->assertDontSee('edit-brand-'.$brand->id);

        $this->actingAs($admin)
            ->post(route('admin.brands.restore', $brand->id))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertNotSoftDeleted('brands', ['id' => $brand->id]);
    }

    public function test_sql_validation_functions_accept_valid_and_reject_invalid_values(): void
    {
        $validImeis = ['490154203237518', '356938035643809', '867530912345673', '123456789012347', '352099001761481'];
        $invalidImeis = ['123', '490154203237519', 'abcdefghijklmno', '', '4901542032375189'];

        foreach ($validImeis as $imei) {
            $row = DB::selectOne('SELECT fn_valid_imei(?) AS ok', [$imei]);
            $this->assertSame(1, (int) $row->ok, "IMEI {$imei} seharusnya sah.");
        }

        foreach ($invalidImeis as $imei) {
            $row = DB::selectOne('SELECT fn_valid_imei(?) AS ok', [$imei]);
            $this->assertSame(0, (int) $row->ok, "IMEI {$imei} seharusnya ditolak.");
        }

        $validPhones = ['081234567890', '+6281234567890', '6285211223344', '0812-3456-7890', '08991234567'];
        $invalidPhones = ['12345', '0215551234', 'abc081234567', '+181234567890', '08123'];

        foreach ($validPhones as $phone) {
            $row = DB::selectOne('SELECT fn_valid_phone(?) AS ok', [$phone]);
            $this->assertSame(1, (int) $row->ok, "Telepon {$phone} seharusnya sah.");
        }

        foreach ($invalidPhones as $phone) {
            $row = DB::selectOne('SELECT fn_valid_phone(?) AS ok', [$phone]);
            $this->assertSame(0, (int) $row->ok, "Telepon {$phone} seharusnya ditolak.");
        }
    }

    public function test_service_request_header_items_trigger_and_auto_doc_number(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $service = Service::query()->where('organization_id', $org->id)->firstOrFail();

        $device = Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => $model->id,
            'nickname' => 'Laptop Kuliah',
        ]);

        $svc = app(ServiceRequestService::class);

        $req1 = $svc->createWithItems(
            $customer->id,
            $org->id,
            $device->id,
            $service->problem_type_id,
            'Laptop mati total',
            [
                [
                    'item_type' => 'service',
                    'service_id' => $service->id,
                    'description' => 'Perbaikan jalur daya',
                    'qty' => 1,
                    'unit_price' => 350000,
                ],
                [
                    'item_type' => 'part',
                    'description' => 'IC Power',
                    'qty' => 2,
                    'unit_price' => 125000,
                ],
            ]
        );

        $req2 = $svc->createWithItems(
            $customer->id,
            $org->id,
            $device->id,
            $service->problem_type_id,
            'Pembersihan kipas',
            [
                [
                    'item_type' => 'service',
                    'service_id' => $service->id,
                    'description' => 'Pembersihan menyeluruh',
                    'qty' => 1,
                    'unit_price' => 100000,
                ],
            ]
        );

        $ym = now()->format('Ym');
        $this->assertSame("RPR-{$ym}-0001", $req1->doc_no);
        $this->assertSame("RPR-{$ym}-0002", $req2->doc_no);
        $this->assertCount(2, $req1->items);
        $this->assertSame('600000.00', $req1->total_amount);
    }

    public function test_service_request_without_items_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ServiceRequestService::class)->createWithItems(1, 1, 1, null, 'Tanpa rincian', []);
    }

    public function test_stock_equals_sum_of_movements_and_negative_stock_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();

        $part = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'BAT-ASUS-14',
            'name' => 'Baterai Vivobook 14',
            'unit' => 'pcs',
            'stock_qty' => 0,
            'unit_price' => 450000,
        ]);

        $stockService = app(StockService::class);
        $stockService->recordMovement($part->id, 10, 'in', $owner->id, notes: 'Stok awal');
        $stockService->recordMovement($part->id, -3, 'out', $owner->id, notes: 'Pemakaian servis');

        $part->refresh();
        $sumMovements = (int) $part->movements()->sum('qty_change');

        $this->assertSame(7, $part->stock_qty);
        $this->assertSame($sumMovements, $part->stock_qty);

        $this->expectException(InvalidArgumentException::class);
        $stockService->recordMovement($part->id, -8, 'out', $owner->id, notes: 'Melebihi stok');
    }
}
