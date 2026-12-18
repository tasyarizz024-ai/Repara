<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationToken;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmailVerificationController extends Controller
{
    public function verify(string $token): RedirectResponse
    {
        $hash = hash('sha256', $token);
        $record = EmailVerificationToken::query()
            ->where('token_hash', $hash)
            ->first();

        if (! $record || $record->used_at !== null || $record->expires_at->isPast()) {
            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Tautan verifikasi tidak sah atau sudah kedaluwarsa.']);
        }

        DB::transaction(function () use ($record): void {
            $record->forceFill(['used_at' => now()])->save();
            $record->user()->update(['email_verified_at' => now()]);
        });

        return redirect()
            ->route('login')
            ->with('status', 'Email berhasil diverifikasi. Silakan masuk ke akun Anda.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()->where('email', strtolower($validated['email']))->first();

        if ($user && $user->email_verified_at === null) {
            $plainToken = Str::random(64);
            EmailVerificationToken::query()->create([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addMinutes(60),
                'created_at' => now(),
            ]);

            $verifyUrl = route('verification.verify', ['token' => $plainToken]);
            Log::info("Tautan verifikasi ulang untuk {$user->email}: {$verifyUrl}");
        }

        return back()->with('status', 'Jika email terdaftar dan belum terverifikasi, tautan baru telah dikirim.');
    }
}
