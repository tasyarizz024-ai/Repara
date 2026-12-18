<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountSecurityController extends Controller
{
    public function loginHistories(Request $request): View
    {
        $histories = LoginHistory::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('account.login-histories', [
            'histories' => $histories,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', new PasswordPolicy],
        ], [
            'current_password.current_password' => 'Kata sandi lama tidak sesuai.',
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
