<?php

declare(strict_types=1);

namespace App\Session;

use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Carbon;

class ExpiringDatabaseSessionHandler extends DatabaseSessionHandler
{
    protected function expired($session): bool
    {
        return parent::expired($session)
            || (isset($session->expires_at) && Carbon::parse($session->expires_at)->isPast());
    }

    protected function getDefaultPayload($data): array
    {
        return array_merge(parent::getDefaultPayload($data), [
            'expires_at' => Carbon::now()->addMinutes($this->minutes),
        ]);
    }
}
