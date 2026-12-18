<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppNotification;
use App\Models\NotificationPreference;
use App\Models\User;

class NotificationPreferenceService
{
    /** @var array<int, string> */
    public const DEFAULT_TYPES = [
        'status_update',
        'estimate_ready',
        'security_alert',
    ];

    public function isInAppEnabled(User $user, string $type): bool
    {
        $pref = NotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('notification_type', $type)
            ->first();

        return $pref ? $pref->in_app_enabled : true;
    }

    public function notifyUser(User $user, string $type, string $title, string $body): ?AppNotification
    {
        if (! $this->isInAppEnabled($user, $type)) {
            return null;
        }

        return AppNotification::query()->create([
            'user_id' => $user->id,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'created_at' => now(),
        ]);
    }
}
