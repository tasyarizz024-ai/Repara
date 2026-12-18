<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use App\Models\SparePart;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week13DatabaseAndProceduresTest extends TestCase
{
    use RefreshDatabase;

    public function test_sp_ajukan_servis_and_sp_buat_estimasi_handle_success_and_signal_errors(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $service = Service::query()->where('organization_id', $org->id)->firstOrFail();

        $device = Device::query()->create([
            'user_id' => $budi->id,
            'model_id' => $model->id,
            'nickname' => 'Laptop Uji',
        ]);

        // 1. Skenario berhasil via sp_ajukan_servis
        DB::statement('CALL sp_ajukan_servis(?, ?, ?, ?, ?, ?, @req_id, @doc_no, @kode, @pesan)', [
            $budi->id,
            $org->id,
            $device->id,
            $service->problem_type_id,
            'Layar tidak menyala',
            'idem-w13-001',
        ]);

        $out = DB::selectOne('SELECT @req_id AS req_id, @doc_no AS doc_no, @kode AS kode, @pesan AS pesan');
        $this->assertSame('OK', $out->kode);
        $this->assertNotNull($out->req_id);
        $this->assertDatabaseHas('service_status_history', [
            'service_request_id' => $out->req_id,
            'to_status' => 'diajukan',
        ]);

        // 2. Idempotensi mengembalikan dokumen sama
        DB::statement('CALL sp_ajukan_servis(?, ?, ?, ?, ?, ?, @req_id2, @doc_no2, @kode2, @pesan2)', [
            $budi->id,
            $org->id,
            $device->id,
            $service->problem_type_id,
            'Layar tidak menyala',
            'idem-w13-001',
        ]);
        $out2 = DB::selectOne('SELECT @req_id2 AS req_id, @kode2 AS kode');
        $this->assertSame('OK_IDEMPOTENT', $out2->kode);
        $this->assertSame((int) $out->req_id, (int) $out2->req_id);

        // Pindahkan status ke diterima -> diperiksa sesuai status_transitions
        DB::table('service_requests')->where('id', $out->req_id)->update(['status' => 'diterima']);
        DB::table('service_requests')->where('id', $out->req_id)->update(['status' => 'diperiksa']);

        ServiceRequestItem::query()->create([
            'service_request_id' => $out->req_id,
            'item_type' => 'service',
            'service_id' => $service->id,
            'description' => 'Perbaikan IC Power',
            'qty' => 1,
            'unit_price' => 1250000,
            'subtotal' => 1250000,
        ]);

        // 3. sp_buat_estimasi (> 1 juta -> menunggu_approval_pemilik)
        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @est_id, @est_kode, @est_pesan)', [
            $out->req_id,
            $dani->id,
            0,
        ]);

        $estOut = DB::selectOne('SELECT @est_id AS est_id, @est_kode AS kode');
        $this->assertSame('OK', $estOut->kode);
        $this->assertDatabaseHas('service_requests', [
            'id' => $out->req_id,
            'status' => 'menunggu_approval_pemilik',
        ]);

        // 4. Skenario gagal aturan (perangkat tidak ditemukan -> SIGNAL 45000)
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('ERR_DEVICE_NOT_FOUND');

        DB::statement('CALL sp_ajukan_servis(?, ?, ?, ?, ?, ?, @r3, @d3, @k3, @p3)', [
            $budi->id,
            $org->id,
            999999,
            null,
            'Perangkat fiktif',
            'idem-w13-err',
        ]);
    }

    public function test_triggers_block_negative_stock_and_illegal_status_transitions_directly_in_db(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $part = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'TRG-001',
            'name' => 'Pasta Termal',
            'stock_qty' => 2,
            'unit_price' => 50000,
        ]);

        try {
            DB::table('spare_parts')->where('id', $part->id)->update(['stock_qty' => -1]);
            $this->fail('Trigger seharusnya menolak stok negatif.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('ERR_STOCK_NEGATIVE', $e->getMessage());
        }

        $device = Device::query()->create([
            'user_id' => $budi->id,
            'model_id' => $model->id,
        ]);

        $req = ServiceRequest::query()->create([
            'doc_no' => 'RPR-TEST-TRG1',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Uji trigger status',
            'total_amount' => 0,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('ERR_ILLEGAL_TRANSITION');

        // Langsung loncat diajukan -> lunas_diserahkan harus ditolak trigger
        DB::table('service_requests')->where('id', $req->id)->update(['status' => 'lunas_diserahkan']);
    }

    public function test_nested_savepoint_skips_insufficient_part_and_keeps_available_part(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $device = Device::query()->create([
            'user_id' => $budi->id,
            'model_id' => $model->id,
        ]);

        $partOk = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'SP-OK',
            'name' => 'RAM 8GB',
            'stock_qty' => 5,
            'unit_price' => 300000,
        ]);

        $partEmpty = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'SP-EMPTY',
            'name' => 'SSD 1TB',
            'stock_qty' => 0,
            'unit_price' => 800000,
        ]);

        $req = ServiceRequest::query()->create([
            'doc_no' => 'RPR-TEST-SP01',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diperiksa',
            'complaint' => 'Upgrade RAM dan SSD',
            'total_amount' => 0,
        ]);

        ServiceRequestItem::query()->create([
            'service_request_id' => $req->id,
            'item_type' => 'part',
            'spare_part_id' => $partOk->id,
            'description' => 'RAM 8GB',
            'qty' => 2,
            'unit_price' => 300000,
            'subtotal' => 600000,
        ]);

        ServiceRequestItem::query()->create([
            'service_request_id' => $req->id,
            'item_type' => 'part',
            'spare_part_id' => $partEmpty->id,
            'description' => 'SSD 1TB',
            'qty' => 1,
            'unit_price' => 800000,
            'subtotal' => 800000,
        ]);

        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @est_id, @k, @p)', [$req->id, $dani->id, 0]);
        $est = DB::selectOne('SELECT @est_id AS id');

        DB::statement('CALL sp_alokasi_stok_savepoint(?, @proc_cnt, @skip_cnt, @sp_kode, @sp_pesan)', [$est->id]);
        $spOut = DB::selectOne('SELECT @proc_cnt AS proc_cnt, @skip_cnt AS skip_cnt, @sp_kode AS kode');

        $this->assertSame('PARTIAL_OK', $spOut->kode);
        $this->assertSame(1, (int) $spOut->proc_cnt);
        $this->assertSame(1, (int) $spOut->skip_cnt);
        $this->assertSame(3, $partOk->fresh()->stock_qty);
        $this->assertSame(2, $partOk->fresh()->reserved_qty);
        $this->assertSame(0, $partEmpty->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_reservations', [
            'estimate_id' => $est->id,
            'spare_part_id' => $partOk->id,
            'qty' => 2,
        ]);
        $this->assertDatabaseMissing('stock_reservations', [
            'estimate_id' => $est->id,
            'spare_part_id' => $partEmpty->id,
        ]);
    }
}
