<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\EmailVerificationToken;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\ProblemType;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use App\Models\User;
use App\Services\Ai\AiGovernanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week15Batch3AiApiAndE2eTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_feedback_pending_actions_and_30_case_evaluation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $problems = ProblemType::query()->limit(2)->get();

        $gov = app(AiGovernanceService::class);

        // #122: AI feedback terpisah antara usulan dan koreksi
        $gov->recordClassificationFeedback(null, $problems[0]->id, $problems[0]->id, $dani->id, 'Sesuai');
        $gov->recordClassificationFeedback(null, $problems[0]->id, $problems[1]->id, $dani->id, 'Koreksi teknisi');
        $stats = $gov->acceptanceStats();
        $this->assertSame(2, $stats['total']);
        $this->assertSame(50.0, $stats['acceptance_rate']);

        // #126: Tindakan berisiko menunggu persetujuan manusia
        $actionId = $gov->proposeRiskyAction($dani, 'draft_estimate', ['amount' => 1500000]);
        $this->assertDatabaseHas('ai_pending_actions', ['id' => $actionId, 'status' => 'pending']);

        $gov->reviewPendingAction($actionId, $sari, 'approved', 'Sesuai hasil pemeriksaan fisik');
        $this->assertDatabaseHas('ai_pending_actions', [
            'id' => $actionId,
            'status' => 'approved',
            'reviewed_by' => $sari->id,
        ]);

        // #127: 30 pertanyaan evaluasi dengan skor tersimpan antarversi
        $cases = [];
        for ($i = 1; $i <= 30; $i++) {
            $cases[] = [
                'question' => $i <= 20 ? "Laptop mati dan lampu charger menyala #{$i}" : "Printer kertas macet #{$i}",
                'expected_keyword' => $i <= 20 ? 'daya' : 'roller',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('ai_eval_cases')->insert($cases);

        $runV1 = $gov->runEvaluation('prompt-v1');
        $this->assertSame(30, $runV1['total_cases']);
        $this->assertSame(100.0, $runV1['score_percent']);
        $this->assertDatabaseHas('ai_eval_runs', ['prompt_version' => 'prompt-v1', 'total_cases' => 30]);
    }

    public function test_api_v1_and_v2_coexist_with_contract_assertions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);

        $order = ServiceRequest::query()->create([
            'doc_no' => 'RPR-API-V2',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Uji kontrak v1 dan v2',
            'total_amount' => 0,
        ]);

        ServiceRequestItem::query()->create([
            'service_request_id' => $order->id,
            'item_type' => 'service',
            'description' => 'Jasa pasang',
            'qty' => 1,
            'unit_price' => 100000,
            'subtotal' => 100000,
        ]);

        // v1 tetap berjalan normal
        $this->actingAs($budi)
            ->getJson("/api/v1/service-requests/{$order->id}")
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['id', 'doc_no', 'status', 'total_amount', 'items'],
            ]);

        // v2 mengembalikan format estimate_breakdown
        $this->actingAs($budi)
            ->getJson("/api/v2/service-requests/{$order->id}")
            ->assertOk()
            ->assertJsonPath('api_version', 'v2')
            ->assertJsonStructure([
                'api_version',
                'data' => [
                    'id',
                    'doc_no',
                    'status',
                    'estimate_breakdown' => ['service_amount', 'parts_amount', 'total_amount', 'items'],
                ],
            ]);
    }

    public function test_end_to_end_web_flow_and_simple_load_benchmark(): void
    {
        $this->seed(DatabaseSeeder::class);
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $service = Service::query()->where('organization_id', $org->id)->firstOrFail();

        // 1. Daftar -> Verifikasi -> Masuk
        $this->post(route('register.store'), [
            'name' => 'E2E Pelanggan',
            'email' => 'e2e@repara.local',
            'phone' => '081234567890',
            'password' => 'E2eAman#2026',
            'privacy_consent' => '1',
        ])->assertRedirect(route('login'));

        $customer = User::query()->where('email', 'e2e@repara.local')->firstOrFail();
        $customer->forceFill(['email_verified_at' => now()])->save();
        EmailVerificationToken::query()->where('user_id', $customer->id)->update(['used_at' => now()]);

        $this->post(route('login.attempt'), [
            'login' => 'e2e@repara.local',
            'password' => 'E2eAman#2026',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($customer);

        // 2. Ajukan servis via sp_ajukan_servis -> periksa -> buat estimasi -> bayar DP webhook
        $device = Device::query()->create(['user_id' => $customer->id, 'model_id' => $model->id]);
        DB::statement('CALL sp_ajukan_servis(?, ?, ?, ?, ?, ?, @req_id, @doc_no, @k, @p)', [
            $customer->id,
            $org->id,
            $device->id,
            $service->problem_type_id,
            'Laptop mati total E2E',
            'e2e-idem-001',
        ]);
        $reqId = (int) DB::selectOne('SELECT @req_id AS id')->id;

        DB::table('service_requests')->where('id', $reqId)->update(['status' => 'diterima']);
        DB::table('service_requests')->where('id', $reqId)->update(['status' => 'diperiksa']);
        ServiceRequestItem::query()->create([
            'service_request_id' => $reqId,
            'item_type' => 'service',
            'service_id' => $service->id,
            'description' => 'Perbaikan daya',
            'qty' => 1,
            'unit_price' => 350000,
            'subtotal' => 350000,
        ]);

        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @est_id, @ek, @ep)', [$reqId, $dani->id, 0]);
        $this->assertSame('menunggu_persetujuan_pelanggan', ServiceRequest::query()->findOrFail($reqId)->status);

        DB::table('service_requests')->where('id', $reqId)->update(['status' => 'menunggu_dp']);
        $payment = Payment::query()->create([
            'service_request_id' => $reqId,
            'payment_type' => 'dp',
            'amount' => 105000,
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'event_id' => 'evt-e2e-dp-1',
            'payment_id' => $payment->id,
            'status' => 'paid',
            'provider_ref' => 'SIM-E2E-1',
        ], JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $payload, (string) config('app.key'));

        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_REPARA_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame('dikerjakan', ServiceRequest::query()->findOrFail($reqId)->status);

        // #78: Uji beban sederhana 15 permintaan ke beranda tanpa galat
        $started = hrtime(true);
        for ($i = 0; $i < 15; $i++) {
            $this->get(route('home'))->assertOk();
        }
        $elapsedMs = (hrtime(true) - $started) / 1_000_000;
        $this->assertLessThan(15000, $elapsedMs);
    }
}
