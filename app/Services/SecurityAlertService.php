<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LoginHistory;
use Illuminate\Support\Facades\DB;

class SecurityAlertService
{
    public function detectBruteForceIp(string $ipAddress, int $threshold = 5, int $windowMinutes = 10): ?int
    {
        $failedCount = LoginHistory::query()
            ->where('ip_address', $ipAddress)
            ->where('result', 'failed')
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->count();

        if ($failedCount < $threshold) {
            return null;
        }

        $alreadyOpen = DB::table('security_alerts')
            ->where('alert_type', 'brute_force_ip')
            ->where('ip_address', $ipAddress)
            ->whereNull('resolved_at')
            ->exists();

        if ($alreadyOpen) {
            return null;
        }

        return (int) DB::table('security_alerts')->insertGetId([
            'alert_type' => 'brute_force_ip',
            'severity' => 'high',
            'ip_address' => $ipAddress,
            'description' => "Terdeteksi {$failedCount} percobaan masuk gagal dari IP {$ipAddress} dalam {$windowMinutes} menit.",
            'metadata' => json_encode(['failed_count' => $failedCount, 'window_minutes' => $windowMinutes], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
