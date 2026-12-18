<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\GenerateReportJob;
use App\Models\BackgroundJobRun;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\User;
use App\Services\SlowQueryMonitorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class Week13Batch4Test extends TestCase
{
    use RefreshDatabase;

    public function test_explain_uses_composite_index_for_customer_order_history(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        DB::table('service_requests')->insert([
            'doc_no' => 'RPR-IDX-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Uji index',
            'total_amount' => 100000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $explain = DB::select(
            'EXPLAIN SELECT id, doc_no, status FROM service_requests FORCE INDEX (idx_sr_customer_status_created) WHERE customer_id = ? AND status = ? ORDER BY created_at DESC',
            [$budi->id, 'diajukan']
        );

        $this->assertNotEmpty($explain);
        $this->assertStringContainsString('idx_sr_customer_status_created', (string) ($explain[0]->key ?? $explain[0]->possible_keys ?? ''));
    }

    public function test_slow_query_log_is_enabled_in_mariadb(): void
    {
        $status = app(SlowQueryMonitorService::class)->status();

        $this->assertSame('ON', $status['slow_query_log']);
        $this->assertNotNull($status['long_query_time']);
    }

    public function test_background_job_tracks_completion_and_failure(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $runOk = BackgroundJobRun::query()->create([
            'user_id' => $admin->id,
            'job_name' => 'GenerateReportJob',
            'status' => 'pending',
        ]);

        (new GenerateReportJob($runOk->id))->handle();
        $this->assertSame('completed', $runOk->fresh()->status);

        $runFail = BackgroundJobRun::query()->create([
            'user_id' => $admin->id,
            'job_name' => 'GenerateReportJob',
            'status' => 'pending',
        ]);

        $jobFail = new GenerateReportJob($runFail->id, simulateFailure: true);
        try {
            $jobFail->handle();
            $this->fail('Seharusnya melempar exception simulasi.');
        } catch (RuntimeException $e) {
            $jobFail->failed($e);
        }

        $this->assertSame('failed', $runFail->fresh()->status);
        $this->assertNotNull($runFail->fresh()->error_message);
    }

    public function test_api_rate_limiter_returns_429_after_limit_without_blocking_other_users(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($budi)->getJson('/api/v1/devices')->assertOk();
        }

        $this->actingAs($budi)->getJson('/api/v1/devices')->assertStatus(429);

        // Pengguna lain tetap bisa mengakses
        $this->actingAs($sari)->getJson('/api/v1/devices')->assertOk();
    }
}
