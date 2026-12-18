<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiCallLog;
use App\Models\User;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiQuotaService;
use App\Services\Ai\Contracts\AiClientInterface;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class Week12AiQuotaPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_quota_is_rejected_before_the_ai_client_is_called(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['ai.daily_quota' => 1]);
        $user = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $client = Mockery::mock(AiClientInterface::class);
        $client->shouldReceive('ask')->once()->andReturn($this->aiResult('Jawaban pertama.'));
        $this->app->instance(AiClientInterface::class, $client);

        $this->actingAs($user)
            ->postJson(route('ai.consult'), ['prompt' => 'Laptop tidak menyala'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->actingAs($user)
            ->postJson(route('ai.consult'), ['prompt' => 'Laptop masih tidak menyala'])
            ->assertStatus(429)
            ->assertJsonPath('ok', false);

        $this->assertDatabaseHas('ai_user_quotas', [
            'user_id' => $user->id,
            'quota_date' => now()->toDateString(),
            'daily_limit' => 1,
            'used_count' => 1,
        ]);
        $this->assertSame(1, AiCallLog::query()->where('status', 'success')->count());
        $this->assertSame(1, AiCallLog::query()->where('status', 'quota_exceeded')->count());
    }

    public function test_admin_can_change_daily_quota_and_customer_is_denied(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        $this->actingAs($customer)
            ->post(route('admin.ai.quotas.update'), ['user_id' => $customer->id, 'daily_limit' => 7])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.ai.quotas.update'), ['user_id' => $customer->id, 'daily_limit' => 7])
            ->assertRedirect()
            ->assertSessionHas('status', 'Kuota AI harian berhasil diperbarui.');

        $this->assertDatabaseHas('ai_user_quotas', [
            'user_id' => $customer->id,
            'quota_date' => now()->toDateString(),
            'daily_limit' => 7,
            'used_count' => 0,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'update_ai_daily_quota',
        ]);
    }

    public function test_sensitive_values_are_masked_for_ai_and_logs_then_restored_for_the_user(): void
    {
        $user = User::query()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $client = Mockery::mock(AiClientInterface::class);
        $sentPrompt = '';
        $client->shouldReceive('ask')
            ->once()
            ->andReturnUsing(function (string $maskedPrompt) use (&$sentPrompt): array {
                $sentPrompt = $maskedPrompt;

                return $this->aiResult('Nama [NAME], email [EMAIL], nomor [PHONE], IMEI [IMEI].');
            });

        $gateway = new AiGateway($client, app(AiQuotaService::class));
        $result = $gateway->consult(
            $user,
            'Saya Budi Santoso, email budi@example.test, nomor 081234567890, IMEI 490154203237518.'
        );

        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('[NAME]', $sentPrompt);
        $this->assertStringContainsString('[EMAIL]', $sentPrompt);
        $this->assertStringContainsString('[PHONE]', $sentPrompt);
        $this->assertStringContainsString('[IMEI]', $sentPrompt);
        $this->assertStringNotContainsString('Budi Santoso', $sentPrompt);
        $this->assertStringNotContainsString('budi@example.test', $sentPrompt);
        $this->assertStringNotContainsString('081234567890', $sentPrompt);
        $this->assertStringNotContainsString('490154203237518', $sentPrompt);
        $this->assertSame(
            'Nama Budi Santoso, email budi@example.test, nomor 081234567890, IMEI 490154203237518.',
            $result['reply']
        );
        $this->assertStringNotContainsString('Budi Santoso', $result['log']->masked_prompt);
        $this->assertStringNotContainsString('budi@example.test', $result['log']->masked_prompt);
        $this->assertStringNotContainsString('081234567890', $result['log']->masked_prompt);
        $this->assertStringNotContainsString('490154203237518', $result['log']->masked_prompt);
        $this->assertStringNotContainsString('Budi Santoso', (string) $result['log']->response_text);
        $this->assertSame(1, DB::table('ai_user_quotas')->where('user_id', $user->id)->value('used_count'));
    }

    /**
     * @return array{provider: string, model: string, text: string, prompt_tokens: int, completion_tokens: int, estimated_cost_usd: float}
     */
    private function aiResult(string $text): array
    {
        return [
            'provider' => 'fake',
            'model' => 'fake-repara-1',
            'text' => $text,
            'prompt_tokens' => 10,
            'completion_tokens' => 10,
            'estimated_cost_usd' => 0.0001,
        ];
    }
}
