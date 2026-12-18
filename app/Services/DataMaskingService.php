<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class DataMaskingService
{
    public function maskPhone(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '-';
        }

        $len = mb_strlen($phone);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return mb_substr($phone, 0, 4).str_repeat('*', $len - 8).mb_substr($phone, -4);
    }

    public function maskImei(?string $imei): string
    {
        if ($imei === null || $imei === '') {
            return '-';
        }

        $len = mb_strlen($imei);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return mb_substr($imei, 0, 4).str_repeat('*', $len - 8).mb_substr($imei, -4);
    }

    public function presentPhone(User $viewer, User $target): string
    {
        $raw = $target->phone;
        $authorized = $viewer->id === $target->id || $viewer->hasPermission('admin.view_audit');

        if (! $authorized) {
            return $this->maskPhone($raw);
        }

        ActivityLog::query()->create([
            'user_id' => $viewer->id,
            'page' => 'sensitive_data_view',
            'action' => 'view_unmasked_phone',
            'metadata' => ['target_user_id' => $target->id],
            'created_at' => now(),
        ]);

        return (string) ($raw ?? '-');
    }
}
