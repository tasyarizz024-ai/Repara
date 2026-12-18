<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use App\Models\SparePart;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week14Batch2TransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tiered_approval_and_separation_of_duty_in_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        // Kecil (<= 1 juta) langsung menunggu persetujuan pelanggan
        $smallReq = ServiceRequest::query()->create([
            'doc_no' => 'RPR-W14-SMALL',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diperiksa',
            'complaint' => 'Servis ringan',
            'total_amount' => 0,
        ]);
        ServiceRequestItem::query()->create([
            'service_request_id' => $smallReq->id,
            'item_type' => 'service',
            'description' => 'Bersihkan kipas',
            'qty' => 1,
            'unit_price' => 150000,
            'subtotal' => 150000,
        ]);
        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @e1, @k1, @p1)', [$smallReq->id, $dani->id, 0]);
        $this->assertSame('menunggu_persetujuan_pelanggan', $smallReq->fresh()->status);

        // Besar (> 1 juta) wajib menunggu_approval_pemilik
        $bigReq = ServiceRequest::query()->create([
            'doc_no' => 'RPR-W14-BIG',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diperiksa',
            'complaint' => 'Ganti motherboard',
            'total_amount' => 0,
        ]);
        ServiceRequestItem::query()->create([
            'service_request_id' => $bigReq->id,
            'item_type' => 'service',
            'description' => 'Motherboard baru',
            'qty' => 1,
            'unit_price' => 1800000,
            'subtotal' => 1800000,
        ]);
        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @e2, @k2, @p2)', [$bigReq->id, $dani->id, 0]);
        $estId = (int) DB::selectOne('SELECT @e2 AS id')->id;
        $this->assertSame('menunggu_approval_pemilik', $bigReq->fresh()->status);

        // Pembuat estimasi (Dani) ditolak menyetujui estimasinya sendiri oleh trigger DB (#92)
        try {
            DB::table('estimates')->where('id', $estId)->update(['approved_by' => $dani->id, 'status' => 'approved']);
            $this->fail('Trigger seharusnya menolak pembuat menyetujui estimasinya sendiri.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('ERR_SEPARATION_OF_DUTY', $e->getMessage());
        }

        // Pemilik (Sari) boleh menyetujui
        DB::table('estimates')->where('id', $estId)->update(['approved_by' => $sari->id, 'status' => 'approved']);
        $this->assertDatabaseHas('estimates', ['id' => $estId, 'approved_by' => $sari->id]);
    }

    public function test_cancel_and_partial_return_procedures_reverse_stock_and_prevent_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        $part = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'W14-RAM-1',
            'name' => 'RAM 16GB',
            'stock_qty' => 5,
            'unit_price' => 400000,
        ]);

        // 1. Uji pembatalan membalik stok (#39)
        $cancelReq = ServiceRequest::query()->create([
            'doc_no' => 'RPR-W14-CNL',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diperiksa',
            'complaint' => 'Upgrade RAM',
            'total_amount' => 0,
        ]);
        ServiceRequestItem::query()->create([
            'service_request_id' => $cancelReq->id,
            'item_type' => 'part',
            'spare_part_id' => $part->id,
            'description' => 'RAM 16GB',
            'qty' => 2,
            'unit_price' => 400000,
            'subtotal' => 800000,
        ]);
        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @e_cnl, @k_cnl, @p_cnl)', [$cancelReq->id, $dani->id, 0]);
        $estCnl = (int) DB::selectOne('SELECT @e_cnl AS id')->id;
        DB::statement('CALL sp_alokasi_stok_savepoint(?, @pc, @sc, @sk, @sp)', [$estCnl]);
        $this->assertSame(3, $part->fresh()->stock_qty);

        DB::statement('CALL sp_batalkan_servis(?, ?, ?, @ck, @cp)', [$cancelReq->id, $budi->id, 'Pelanggan batal']);
        $this->assertSame('batal', $cancelReq->fresh()->status);
        $this->assertSame(5, $part->fresh()->stock_qty);
        $this->assertSame(0, $part->fresh()->reserved_qty);

        // Pembatalan kedua ditolak
        try {
            DB::statement('CALL sp_batalkan_servis(?, ?, ?, @ck2, @cp2)', [$cancelReq->id, $budi->id, 'Ulang']);
            $this->fail('Pembatalan kedua seharusnya ditolak.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('ERR_ALREADY_FINAL', $e->getMessage());
        }

        // 2. Uji retur sebagian (#99)
        $retReq = ServiceRequest::query()->create([
            'doc_no' => 'RPR-W14-RET',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'lunas_diserahkan',
            'complaint' => 'Beli 3 unit part',
            'total_amount' => 1200000,
        ]);
        $retItem = ServiceRequestItem::query()->create([
            'service_request_id' => $retReq->id,
            'item_type' => 'part',
            'spare_part_id' => $part->id,
            'description' => 'RAM 16GB',
            'qty' => 3,
            'unit_price' => 400000,
            'subtotal' => 1200000,
        ]);

        DB::statement('CALL sp_retur_servis(?, ?, ?, ?, ?, @rid, @ref, @rk, @rp)', [
            $retReq->id,
            $retItem->id,
            2,
            $dani->id,
            'Tidak terpakai 2 unit',
        ]);
        $retOut = DB::selectOne('SELECT @rid AS id, @ref AS refund, @rk AS kode');
        $this->assertSame('OK', $retOut->kode);
        $this->assertSame('800000.00', (string) $retOut->refund);
        $this->assertSame(7, $part->fresh()->stock_qty);

        // Retur melebihi sisa (3 - 2 = 1) harus ditolak
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('ERR_RETURN_EXCEEDS_QTY');
        DB::statement('CALL sp_retur_servis(?, ?, ?, ?, ?, @rid2, @ref2, @rk2, @rp2)', [
            $retReq->id,
            $retItem->id,
            2,
            $dani->id,
            'Melebihi batas',
        ]);
    }

    public function test_overdue_documents_timeline_view_and_stock_release_event_exist(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        DB::statement('CALL sp_ajukan_servis(?, ?, ?, ?, ?, ?, @rid, @dno, @k, @p)', [
            $budi->id,
            $org->id,
            $device->id,
            null,
            'Uji timeline & tenggat',
            'idem-w14-tl',
        ]);
        $reqId = (int) DB::selectOne('SELECT @rid AS id')->id;

        DB::table('service_requests')->where('id', $reqId)->update(['due_at' => now()->subDays(2)]);
        $overdueCount = DB::table('service_requests')
            ->where('due_at', '<', now())
            ->whereNotIn('status', ['lunas_diserahkan', 'batal'])
            ->count();

        $this->assertGreaterThanOrEqual(1, $overdueCount);

        $timeline = DB::table('v_service_timeline')->where('service_request_id', $reqId)->get();
        $this->assertCount(1, $timeline);

        $eventRow = DB::selectOne("SELECT EVENT_NAME, STATUS FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE() AND EVENT_NAME = 'ev_lepas_penahanan_stok'");
        $this->assertNotNull($eventRow);
    }
}
