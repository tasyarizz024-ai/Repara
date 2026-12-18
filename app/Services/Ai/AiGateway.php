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
        private readonly AiQuotaService $quotaService,
    ) {}

    /**
     * @return array{ok: bool, reply: string, disclaimer: string, log: AiCallLog}
     */
    public function consult(?User $user, string $rawPrompt, string $featureCode = 'troubleshoot'): array
    {
        $startedAt = hrtime(true);
        [$maskedPrompt, $replacements] = $this->maskSensitiveData($rawPrompt, $user);

        if ($user && ! $this->quotaService->consume($user)) {
            $log = AiCallLog::query()->create([
                'user_id' => $user->id,
                'feature_code' => $featureCode,
                'provider' => 'quota',
                'model' => 'daily-limit',
                'masked_prompt' => $maskedPrompt,
                'response_text' => null,
                'status' => 'quota_exceeded',
                'error_message' => 'Kuota konsultasi AI harian telah habis.',
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
                'estimated_cost_usd' => 0,
                'latency_ms' => 0,
                'created_at' => now(),
            ]);

            return [
                'ok' => false,
                'reply' => 'Kuota konsultasi AI hari ini telah habis. Silakan coba kembali besok.',
                'disclaimer' => 'Saran awal, bukan diagnosis final.',
                'log' => $log,
            ];
        }

        try {
            $result = $this->client->ask($maskedPrompt, $featureCode);
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $maskedResponse = $this->redactKnownValues($result['text'], $replacements);

            $log = AiCallLog::query()->create([
                'user_id' => $user?->id,
                'feature_code' => $featureCode,
                'provider' => $result['provider'],
                'model' => $result['model'],
                'masked_prompt' => $maskedPrompt,
                'response_text' => $maskedResponse,
                'status' => 'success',
                'prompt_tokens' => $result['prompt_tokens'],
                'completion_tokens' => $result['completion_tokens'],
                'estimated_cost_usd' => $result['estimated_cost_usd'],
                'latency_ms' => $latencyMs,
                'created_at' => now(),
            ]);

            return [
                'ok' => true,
                'reply' => strtr($maskedResponse, $replacements),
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
        [$masked] = $this->maskSensitiveData($text, null);

        return $masked;
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     */
    private function maskSensitiveData(string $text, ?User $user): array
    {
        $replacements = [];
        $counts = [];
        $replace = function (string $value, string $type) use (&$replacements, &$counts): string {
            if ($value === '') {
                return $value;
            }

            $existing = array_search($value, $replacements, true);
            if ($existing !== false) {
                return $existing;
            }

            $counts[$type] = ($counts[$type] ?? 0) + 1;
            $placeholder = $counts[$type] === 1
                ? '['.$type.']'
                : '['.$type.'_'.$counts[$type].']';
            $replacements[$placeholder] = $value;

            return $placeholder;
        };

        $masked = preg_replace_callback(
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i',
            fn (array $match): string => $replace($match[0], 'EMAIL'),
            $text
        ) ?? $text;

        $userPhone = $user?->phone;
        if (is_string($userPhone) && $userPhone !== '') {
            $masked = str_ireplace($userPhone, $replace($userPhone, 'PHONE'), $masked);
        }

        $masked = preg_replace_callback(
            '/(?<!\d)(?:\+62|62|0)[0-9\-\s]{8,14}(?!\d)/',
            fn (array $match): string => $replace(trim($match[0]), 'PHONE'),
            $masked
        ) ?? $masked;

        $masked = preg_replace_callback(
            '/\b\d{15}\b/',
            fn (array $match): string => $replace($match[0], 'IMEI'),
            $masked
        ) ?? $masked;

        $userName = $user?->name;
        if (is_string($userName) && $userName !== '') {
            $masked = preg_replace_callback(
                '/'.preg_quote($userName, '/').'/iu',
                fn (array $match): string => $replace($match[0], 'NAME'),
                $masked
            ) ?? $masked;
        }

        return [$masked, $replacements];
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function redactKnownValues(string $text, array $replacements): string
    {
        foreach ($replacements as $placeholder => $value) {
            $text = str_ireplace($value, $placeholder, $text);
        }

        return $text;
    }
}
