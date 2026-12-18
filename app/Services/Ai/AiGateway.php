<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiCallLog;
use App\Models\User;
use App\Services\Ai\Contracts\AiClientInterface;
use Throwable;

class AiGateway
{
    public function __construct(
        private readonly AiClientInterface $client,
    ) {}

    /**
     * @return array{ok: bool, reply: string, disclaimer: string, log: AiCallLog}
     */
    public function consult(?User $user, string $rawPrompt, string $featureCode = 'troubleshoot'): array
    {
        $startedAt = hrtime(true);
        $maskedPrompt = $this->maskPii($rawPrompt);

        try {
            $result = $this->client->ask($maskedPrompt, $featureCode);
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

            $log = AiCallLog::query()->create([
                'user_id' => $user?->id,
                'feature_code' => $featureCode,
                'provider' => $result['provider'],
                'model' => $result['model'],
                'masked_prompt' => $maskedPrompt,
                'response_text' => $result['text'],
                'status' => 'success',
                'prompt_tokens' => $result['prompt_tokens'],
                'completion_tokens' => $result['completion_tokens'],
                'estimated_cost_usd' => $result['estimated_cost_usd'],
                'latency_ms' => $latencyMs,
                'created_at' => now(),
            ]);

            return [
                'ok' => true,
                'reply' => $result['text'],
                'disclaimer' => 'Saran awal, bukan diagnosis final.',
                'log' => $log,
            ];
        } catch (Throwable $e) {
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

            $log = AiCallLog::query()->create([
                'user_id' => $user?->id,
                'feature_code' => $featureCode,
                'provider' => 'fake',
                'model' => 'unknown',
                'masked_prompt' => $maskedPrompt,
                'response_text' => null,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
                'estimated_cost_usd' => 0,
                'latency_ms' => $latencyMs,
                'created_at' => now(),
            ]);

            return [
                'ok' => false,
                'reply' => 'Asisten AI sedang mengalami gangguan. Silakan coba lagi beberapa saat.',
                'disclaimer' => 'Saran awal, bukan diagnosis final.',
                'log' => $log,
            ];
        }
    }

    public function maskPii(string $text): string
    {
        $masked = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[EMAIL]', $text) ?? $text;
        $masked = preg_replace('/(?:\+62|62|0)[0-9\-\s]{8,14}/', '[PHONE]', $masked) ?? $masked;

        return (string) (preg_replace('/\b\d{15}\b/', '[IMEI]', $masked) ?? $masked);
    }
}
