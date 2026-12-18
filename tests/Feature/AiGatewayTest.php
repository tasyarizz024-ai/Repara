<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiCallLog;
use App\Models\User;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiQuotaService;
use App\Services\Ai\FakeAiClient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AiGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_call_logs_record_success_with_masked_pii_and_daily_cost_report(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        $response = $this->actingAs($customer)->postJson(route('ai.consult'), [
            'prompt' => 'Laptop mati, hubungi saya di 081234567890 atau budi@gmail.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('disclaimer', 'Saran awal, bukan diagnosis final.');

        $log = AiCallLog::query()->firstOrFail();
        $this->assertSame('success', $log->status);
        $this->assertStringNotContainsString('081234567890', $log->masked_prompt);
        $this->assertStringNotContainsString('budi@gmail.com', $log->masked_prompt);
        $this->assertStringContainsString('[PHONE]', $log->masked_prompt);
        $this->assertStringContainsString('[EMAIL]', $log->masked_prompt);

        $dailyReport = DB::table('ai_call_logs')
            ->selectRaw('user_id, DATE(created_at) as call_date, COUNT(*) as total_calls, SUM(estimated_cost_usd) as total_cost')
            ->groupByRaw('user_id, DATE(created_at)')
            ->first();

        $this->assertNotNull($dailyReport);
        $this->assertSame(1, (int) $dailyReport->total_calls);
    }

    public function test_ai_call_logs_record_failed_invocation(): void
    {
        $gateway = new AiGateway(new FakeAiClient(shouldFail: true), app(AiQuotaService::class));
        $result = $gateway->consult(null, 'Printer tidak menyala');

        $this->assertFalse($result['ok']);
        $this->assertSame('failed', $result['log']->status);
        $this->assertNotNull($result['log']->error_message);
        $this->assertDatabaseHas('ai_call_logs', ['status' => 'failed']);
    }
}
