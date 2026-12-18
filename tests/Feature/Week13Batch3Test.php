<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week13Batch3Test extends TestCase
{
    use RefreshDatabase;

    public function test_contextual_ai_uses_own_devices_and_orders_and_blocks_foreign_order(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $other = User::query()->create([
            'name' => 'Pelanggan Lain',
            'email' => 'other@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $budiDevice = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);
        $otherDevice = Device::query()->create(['user_id' => $other->id, 'model_id' => $model->id]);

        ServiceRequest::query()->create([
            'doc_no' => 'RPR-202612-8801',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $budiDevice->id,
            'status' => 'diajukan',
            'complaint' => 'Laptop Budi mati',
            'total_amount' => 150000,
        ]);

        ServiceRequest::query()->create([
            'doc_no' => 'RPR-202612-9902',
            'customer_id' => $other->id,
            'organization_id' => $org->id,
            'device_id' => $otherDevice->id,
            'status' => 'diajukan',
            'complaint' => 'Laptop rahasia orang lain',
            'total_amount' => 250000,
        ]);

        $resOwn = $this->actingAs($budi)->postJson(route('ai.consult'), [
            'prompt' => 'Kenapa laptop saya mati?',
        ]);
        $resOwn->assertOk()->assertJsonPath('ok', true);
        $this->assertNotEmpty($resOwn->json('references'));
        $this->assertStringContainsString('RPR-202612-8801', implode(' ', $resOwn->json('references')));

        $resForeign = $this->actingAs($budi)->postJson(route('ai.consult'), [
            'prompt' => 'Cek status pesanan RPR-202612-9902',
        ]);
        $resForeign->assertStatus(403)->assertJsonPath('ok', false);
    }

    public function test_reports_period_comparison_window_trends_and_csv_export(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        DB::table('service_requests')->insert([
            [
                'doc_no' => 'RPR-REP-1101',
                'customer_id' => $budi->id,
                'organization_id' => $org->id,
                'device_id' => $device->id,
                'status' => 'lunas_diserahkan',
                'complaint' => 'Servis November',
                'total_amount' => 500000,
                'created_at' => '2026-11-15 10:00:00',
                'updated_at' => '2026-11-15 10:00:00',
            ],
            [
                'doc_no' => 'RPR-REP-1201',
                'customer_id' => $budi->id,
                'organization_id' => $org->id,
                'device_id' => $device->id,
                'status' => 'lunas_diserahkan',
                'complaint' => 'Servis Desember',
                'total_amount' => 750000,
                'created_at' => '2026-12-15 10:00:00',
                'updated_at' => '2026-12-15 10:00:00',
            ],
        ]);

        $this->actingAs($admin)
            ->getJson('/api/v1/reports/period-comparison?month=2026-12')
            ->assertOk()
            ->assertJsonPath('current_total', 750000)
            ->assertJsonPath('previous_total', 500000)
            ->assertJsonPath('difference', 250000)
            ->assertJsonPath('percentage_change', 50);

        // Bulan tanpa data sebelumnya tidak error division-by-zero
        $this->actingAs($admin)
            ->getJson('/api/v1/reports/period-comparison?month=2026-11')
            ->assertOk()
            ->assertJsonPath('previous_total', 0)
            ->assertJsonPath('percentage_change', null);

        $trends = $this->actingAs($admin)->getJson('/api/v1/reports/window-trends')->assertOk();
        $this->assertCount(2, $trends->json('data'));
        $this->assertSame('1250000.00', $trends->json('data.1.running_total'));

        $csv = $this->actingAs($admin)->get('/api/v1/reports/export?from=2026-11-01&to=2026-12-31');
        $csv->assertOk();
        $this->assertStringContainsString('RPR-REP-1201', $csv->streamedContent());
    }

    public function test_comments_validate_mentions_and_soft_delete_and_activity_feed_paginates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $outsider = User::query()->create([
            'name' => 'Orang Luar',
            'email' => 'outsider@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        $order = ServiceRequest::query()->create([
            'doc_no' => 'RPR-CMT-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Uji komentar',
            'total_amount' => 0,
        ]);

        // Menyebut pengguna luar yang tidak berhak ditolak 422
        $this->actingAs($budi)->postJson(route('comments.store', $order), [
            'body' => 'Halo @outsider',
            'mentioned_user_ids' => [$outsider->id],
        ])->assertStatus(422);

        $created = $this->actingAs($budi)->postJson(route('comments.store', $order), [
            'body' => 'Mohon dicek @sari',
            'mentioned_user_ids' => [$sari->id],
        ])->assertStatus(201);

        $commentId = (int) $created->json('data.id');
        $this->actingAs($budi)->deleteJson(route('comments.destroy', $commentId))->assertOk();
        $this->assertSoftDeleted(Comment::class, ['id' => $commentId]);

        ActivityLog::query()->create([
            'user_id' => $budi->id,
            'page' => '/orders',
            'action' => 'comment_added',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($budi)->getJson(route('activity.feed'))->assertOk()->assertJsonCount(1, 'data');
    }
}
