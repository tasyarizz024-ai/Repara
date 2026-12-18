<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppNotification;
use App\Models\ErrorLog;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class ErrorMonitorService
{
    public function report(Throwable $exception, string $location, ?int $userId = null): ErrorLog
    {
        $sanitizedMessage = $this->redactSecrets($exception->getMessage());

        $log = ErrorLog::query()->create([
            'user_id' => $userId,
            'level' => 'error',
            'location' => Str::limit($location, 180, ''),
            'message' => $sanitizedMessage,
            'context' => ['exception' => $exception::class],
            'created_at' => now(),
        ]);

        $admins = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'admin'))
            ->get();

        foreach ($admins as $admin) {
            AppNotification::query()->create([
                'user_id' => $admin->id,
                'title' => 'Peringatan Galat Sistem',
                'body' => "Terjadi galat pada {$location}. Lihat error_logs #{$log->id} untuk rincian.",
                'type' => 'error_alert',
                'created_at' => now(),
            ]);
        }

        return $log;
    }

    private function redactSecrets(string $message): string
    {
        $clean = preg_replace('/(password|secret|token|key)\s*[:=]\s*\S+/i', '$1=[REDACTED]', $message) ?? $message;

        return Str::limit($clean, 500, '');
    }
}
