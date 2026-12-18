<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class TwoFactorController extends Controller
{
    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ]);

        $pendingUserId = $request->session()->get('two_factor_user_id');
        if (! $pendingUserId) {
            return redirect()->route('login')->withErrors(['login' => 'Sesi verifikasi dua langkah tidak ditemukan.']);
        }

        $codeHash = hash('sha256', $validated['otp_code']);

        $record = TwoFactorCode::query()
            ->where('user_id', $pendingUserId)
            ->where('code_hash', $codeHash)
            ->orderByDesc('id')
            ->first();

        if (! $record || $record->used_at !== null || $record->expires_at->isPast()) {
            return back()->withErrors(['otp_code' => 'Kode verifikasi tidak sah atau sudah kedaluwarsa.']);
        }

        $record->forceFill(['used_at' => now()])->save();

        $user = User::query()->findOrFail($pendingUserId);
        $remember = (bool) $request->session()->pull('two_factor_remember', false);
        $request->session()->forget('two_factor_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $fallback = Route::has('demo.customer') ? route('demo.customer') : route('home');

        return redirect()->intended($fallback)->with('status', 'Verifikasi dua langkah berhasil.');
    }
}
