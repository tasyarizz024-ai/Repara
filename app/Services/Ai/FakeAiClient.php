<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Services\Ai\Contracts\AiClientInterface;
use RuntimeException;

class FakeAiClient implements AiClientInterface
{
    public function __construct(
        private readonly bool $shouldFail = false,
    ) {}

    public function ask(string $maskedPrompt, string $featureCode = 'troubleshoot'): array
    {
        if ($this->shouldFail) {
            throw new RuntimeException('Simulasi gangguan layanan AI.');
        }

        $lower = mb_strtolower($maskedPrompt);
        $reply = match (true) {
            str_contains($lower, 'charger') || str_contains($lower, 'mati') => 'Kemungkinan awal: jalur daya atau IC power bermasalah, atau baterai mengalami korsleting. Coba lepas adaptor dan tekan tombol daya 15 detik.',
            str_contains($lower, 'baterai') || str_contains($lower, 'panas') => 'Kemungkinan awal: kesehatan sel baterai menurun atau sistem pendingin berdebu. Periksa suhu dan riwayat siklus baterai di mitra servis.',
            str_contains($lower, 'printer') || str_contains($lower, 'macet') => 'Kemungkinan awal: roller penarik kertas kotor atau aus. Matikan printer sebelum memeriksa jalur kertas.',
            default => 'Kemungkinan awal telah dicatat dari gejala Anda. Silakan pilih mitra sesuai kategori perangkat untuk pemeriksaan fisik dan estimasi resmi.',
        };

        return [
            'provider' => 'fake',
            'model' => 'fake-repara-1',
            'text' => $reply,
            'prompt_tokens' => max(12, (int) ceil(mb_strlen($maskedPrompt) / 4)),
            'completion_tokens' => (int) ceil(mb_strlen($reply) / 4),
            'estimated_cost_usd' => 0.000120,
        ];
    }
}
