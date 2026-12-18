<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class RoleRedirect
{
    public static function pathFor(User $user): string
    {
        $roles = $user->roles()->pluck('name')->all();

        if (in_array('admin', $roles, true)) {
            return route('admin.dashboard');
        }

        if (in_array('mitra_pemilik', $roles, true) || in_array('mitra_teknisi', $roles, true)) {
            return route('partner.dashboard');
        }

        return route('customer.dashboard');
    }
}
