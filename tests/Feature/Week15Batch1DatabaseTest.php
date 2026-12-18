<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week15Batch1DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_accounting_period_blocks_updates_and_reopen_records_reason(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        $order = ServiceRequest::query()->create([
            'doc_no' => 'RPR-PER-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Uji periode tertutup',
            'total_amount' => 100000,
        ]);

        $periodYm = now()->format('Y-m');
        DB::statement('CALL sp_tutup_periode(?, ?, ?, @k, @p)', [$org->id, $periodYm, $sari->id]);

        try {
            DB::table('service_requests')->where('id', $order->id)->update(['status' => 'diterima']);
            $this->fail('Trigger seharusnya menolak perubahan pada periode tertutup.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('ERR_PERIOD_LOCKED', $e->getMessage());
        }

        // Pembukaan kembali periode tercatat beserta alasannya
        DB::table('accounting_periods')
            ->where('organization_id', $org->id)
            ->where('period_ym', $periodYm)
            ->update([
                'status' => 'open',
                'reopen_reason' => 'Koreksi salah input nominal',
                'reopened_by' => $sari->id,
                'reopened_at' => now(),
            ]);

        DB::table('service_requests')->where('id', $order->id)->update(['status' => 'diterima']);
        $this->assertSame('diterima', $order->fresh()->status);
        $this->assertDatabaseHas('accounting_periods', [
            'organization_id' => $org->id,
            'reopen_reason' => 'Koreksi salah input nominal',
        ]);
    }

    public function test_daily_revenue_summary_and_scheduled_event_are_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        ServiceRequest::query()->create([
            'doc_no' => 'RPR-REV-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'lunas_diserahkan',
            'complaint' => 'Servis 1',
            'total_amount' => 300000,
        ]);

        ServiceRequest::query()->create([
            'doc_no' => 'RPR-REV-002',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'lunas_diserahkan',
            'complaint' => 'Servis 2',
            'total_amount' => 450000,
        ]);

        $today = now()->toDateString();
        DB::statement('CALL sp_rekap_harian(?)', [$today]);
        DB::statement('CALL sp_rekap_harian(?)', [$today]); // Panggil 2x tidak menggandakan

        $this->assertSame(1, DB::table('summary_daily_revenue')->where('organization_id', $org->id)->where('revenue_date', $today)->count());
        $summary = DB::table('summary_daily_revenue')->where('organization_id', $org->id)->where('revenue_date', $today)->first();
        $this->assertSame(2, (int) $summary->total_orders);
        $this->assertSame('750000.00', (string) $summary->total_revenue);

        $event = DB::selectOne("SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE() AND EVENT_NAME = 'ev_rekap_harian'");
        $this->assertNotNull($event);
    }

    public function test_cursor_procedure_calculates_storage_fee_once_for_overdue_completed_orders(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        $order = ServiceRequest::query()->create([
            'doc_no' => 'RPR-STO-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'selesai',
            'complaint' => 'Belum diambil 17 hari',
            'total_amount' => 0,
        ]);
        ServiceRequestItem::query()->create([
            'service_request_id' => $order->id,
            'item_type' => 'service',
            'description' => 'Servis awal',
            'qty' => 1,
            'unit_price' => 200000,
            'subtotal' => 200000,
        ]);

        // Set updated_at ke 17 hari lalu -> telat 3 hari di atas batas 14 hari
        DB::table('service_requests')->where('id', $order->id)->update(['updated_at' => now()->subDays(17)]);

        DB::statement('CALL sp_hitung_biaya_penitipan(?, @proc, @k, @p)', [10000]);
        $out1 = DB::selectOne('SELECT @proc AS proc, @k AS kode');
        $this->assertSame('OK', $out1->kode);
        $this->assertSame(1, (int) $out1->proc);

        // 200.000 + (3 * 10.000) = 230.000
        $this->assertSame('230000.00', (string) $order->fresh()->total_amount);

        // Jalankan ulang tidak menggandakan denda
        DB::statement('CALL sp_hitung_biaya_penitipan(?, @proc2, @k2, @p2)', [10000]);
        $out2 = DB::selectOne('SELECT @proc2 AS proc');
        $this->assertSame(0, (int) $out2->proc);
        $this->assertSame('230000.00', (string) $order->fresh()->total_amount);
    }
}
