<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserStatusController extends Controller
{
    public function toggle(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        if ($validated['status'] === 'inactive') {
            $user->forceFill([
                'status' => 'inactive',
                'deactivation_reason' => $validated['reason'],
                'deactivated_by' => $request->user()->id,
                'deactivated_at' => now(),
            ])->save();
        } else {
            $user->forceFill([
                'status' => 'active',
                'deactivation_reason' => $validated['reason'],
                'deactivated_by' => $request->user()->id,
                'deactivated_at' => now(),
                'failed_attempts' => 0,
                'locked_until' => null,
            ])->save();
        }

        return back()->with('status', "Status akun {$user->email} diperbarui menjadi {$validated['status']}.");
    }
}
