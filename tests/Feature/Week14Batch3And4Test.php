<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ProblemType;
use App\Models\ServiceRequest;
use App\Models\SocialIdentity;
use App\Models\User;
use App\Services\Ai\AiSafeQueryService;
use App\Services\Ai\AiToolRouterService;
use App\Services\AttachmentVersionService;
use App\Services\OutboundWebhookService;
use App\Services\QueryCacheService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class Week14Batch3And4Test extends TestCase
{
    use RefreshDatabase;

    public function test_crosstab_and_safe_dynamic_filter_reject_injection(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $problem = ProblemType::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        ServiceRequest::query()->create([
            'doc_no' => 'RPR-XTAB-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'problem_type_id' => $problem->id,
            'status' => 'diajukan',
            'complaint' => 'Uji crosstab',
            'total_amount' => 100000,
        ]);

        $this->actingAs($admin)->getJson('/api/v1/reports/crosstab')
            ->assertOk()
            ->assertJsonStructure(['months', 'matrix']);

        // Kolom berbahaya ditolak 422
        $this->actingAs($admin)->getJson('/api/v1/reports/filter?sort_by=id;DROP TABLE users')
            ->assertStatus(422);

        $this->actingAs($admin)->getJson('/api/v1/reports/filter?sort_by=total_amount&sort_dir=asc')
            ->assertOk();
    }

    public function test_query_cache_stores_and_invalidates(): void
    {
        $cache = app(QueryCacheService::class);
        $calls = 0;

        $first = $cache->remember('dashboard:test', 300, function () use (&$calls): array {
            $calls++;

            return ['total' => 42];
        });

        $second = $cache->remember('dashboard:test', 300, function () use (&$calls): array {
            $calls++;

            return ['total' => 99];
        });

        $this->assertFalse($first['cached']);
        $this->assertTrue($second['cached']);
        $this->assertSame(1, $calls);

        $cache->invalidate('dashboard:test');

        $third = $cache->remember('dashboard:test', 300, function () use (&$calls): array {
            $calls++;

            return ['total' => 100];
        });

        $this->assertFalse($third['cached']);
        $this->assertSame(100, $third['data']['total']);
    }

    public function test_ai_safe_query_and_registered_tools_enforce_allowlists(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        $safe = app(AiSafeQueryService::class);

        $rows = $safe->executeSafeSelect($budi, 'SELECT status, total_orders FROM v_ai_orders_summary');
        $this->assertIsArray($rows);

        try {
            $safe->executeSafeSelect($budi, 'DELETE FROM users WHERE id = 1');
            $this->fail('Seharusnya menolak DELETE.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('SELECT', $e->getMessage());
        }

        try {
            $safe->executeSafeSelect($budi, 'SELECT * FROM users');
            $this->fail('Seharusnya menolak tabel non-view v_ai_*.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak diizinkan', $e->getMessage());
        }

        $router = app(AiToolRouterService::class);
        $mitraRes = $router->call($budi, 'cari_mitra', ['keyword' => 'Sari']);
        $this->assertSame('cari_mitra', $mitraRes['tool']);
        $this->assertNotEmpty($mitraRes['result']);

        $this->expectException(InvalidArgumentException::class);
        $router->call($budi, 'hapus_semua_data', []);
    }

    public function test_social_account_merge_requires_existing_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        $this->get(route('auth.google.redirect'));
        $state = session('oauth_google_state');

        $this->get(route('auth.google.callback', [
            'state' => $state,
            'sub' => 'g-merge-001',
            'email' => $budi->email,
            'name' => 'Budi Google',
        ]))->assertRedirect(route('login'))->assertSessionHasErrors('login');

        $this->assertGuest();

        // Sandi salah ditolak
        $this->post(route('auth.google.confirm-merge'), ['password' => 'Salah#999'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();

        // Sandi benar menggabungkan akun
        $this->post(route('auth.google.confirm-merge'), ['password' => 'Repara#2026'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($budi);
        $this->assertTrue(SocialIdentity::query()->where('user_id', $budi->id)->where('provider', 'google')->exists());
    }

    public function test_outbound_webhook_signs_hmac_and_retries_three_times_and_api_docs_load(): void
    {
        $this->seed(DatabaseSeeder::class);
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();

        DB::table('webhook_endpoints')->insert([
            'organization_id' => $org->id,
            'url' => 'https://partner.example.test/webhook',
            'secret' => 'whsec_test_123',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Http::fake([
            'partner.example.test/*' => Http::sequence()
                ->push('err1', 500)
                ->push('err2', 500)
                ->push(['received' => true], 200),
        ]);

        $delivered = app(OutboundWebhookService::class)->dispatch($org->id, 'service_request.status_changed', [
            'doc_no' => 'RPR-WH-001',
            'status' => 'dikerjakan',
        ]);

        $this->assertSame(1, $delivered);
        $this->assertDatabaseHas('webhook_deliveries', [
            'event_name' => 'service_request.status_changed',
            'attempts' => 3,
            'status' => 'delivered',
        ]);

        $this->get(route('docs.api'))->assertOk()->assertSee('/api/v1/devices');
    }

    public function test_attachment_versioning_restores_old_version_and_enforces_50mb_quota(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $svc = app(AttachmentVersionService::class);

        $png1 = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file1 = UploadedFile::fake()->createWithContent('v1.png', $png1);
        $file2 = UploadedFile::fake()->createWithContent('v2.png', $png1);

        $att = $svc->uploadVersion($budi, $file1, 'service_requests', 1);
        $v1Path = $att->path;

        $att = $svc->uploadVersion($budi, $file2, 'service_requests', 1, $att);
        $this->assertNotSame($v1Path, $att->path);

        $restored = $svc->restoreVersion($att, 1);
        $this->assertSame($v1Path, $restored->path);

        // Simulasi kuota penuh 50 MB -> unggah berikutnya ditolak
        Attachment::query()->where('id', $att->id)->update(['size_bytes' => 52_428_800]);
        $file3 = UploadedFile::fake()->createWithContent('v3.png', $png1);

        $this->expectException(InvalidArgumentException::class);
        $svc->uploadVersion($budi, $file3, 'service_requests', 1);
    }
}
