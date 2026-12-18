<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AppNotification;
use App\Models\LoginHistory;
use App\Models\TwoFactorCode;
use App\Models\User;
use App\Services\EmailOutboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

class AuthenticatedSessionController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $login = trim($request->string('login')->toString());
        $password = $request->string('password')->toString();

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            $this->recordHistory($request, $user, $login, 'locked');

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Akun dikunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.']);
        }

        if ($user && $user->locked_until && $user->locked_until->isPast()) {
            $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();
        }

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            if ($user) {
                $attempts = $user->failed_attempts + 1;
                $user->forceFill([
                    'failed_attempts' => $attempts,
                    'locked_until' => $attempts >= 5 ? now()->addMinutes(15) : null,
                ])->save();

                if ($attempts === 5) {
                    AppNotification::query()->create([
                        'user_id' => $user->id,
                        'title' => 'Akun dikunci sementara',
                        'body' => 'Akun dikunci selama 15 menit setelah lima kali percobaan masuk gagal. Jika ini bukan Anda, segera periksa keamanan akun.',
                        'type' => 'security',
                        'created_at' => now(),
                    ]);
                }
            }

            $this->recordHistory($request, $user, $login, 'failed');

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Email atau kata sandi salah.']);
        }

        if ($user->status !== 'active') {
            $this->recordHistory($request, $user, $login, 'inactive');

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Akun Anda dinonaktifkan.']);
        }

        if ($user->email_verified_at === null) {
            $this->recordHistory($request, $user, $login, 'unverified');

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Email Anda belum diverifikasi. Silakan periksa tautan verifikasi.']);
        }

        $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();
        $this->recordHistory($request, $user, $login, 'success');

        if ($user->two_factor_enabled) {
            $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            TwoFactorCode::query()->create([
                'user_id' => $user->id,
                'code_hash' => hash('sha256', $plainOtp),
                'expires_at' => now()->addMinutes(5),
                'created_at' => now(),
            ]);

            app(EmailOutboxService::class)->queue(
                $user->email,
                'Kode Verifikasi Dua Langkah REPARA',
                "Kode verifikasi Anda: {$plainOtp}. Berlaku selama 5 menit."
            );

            $request->session()->put('two_factor_user_id', $user->id);
            $request->session()->put('two_factor_remember', $request->boolean('remember'));

            return redirect()->route('two-factor')->with('status', 'Kode verifikasi 6 digit dikirim ke email Anda.');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $fallback = Route::has('demo.customer') ? route('demo.customer') : route('home');

        return redirect()->intended($fallback)->with('status', 'Berhasil masuk ke REPARA.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda telah keluar.');
    }

    private function recordHistory(Request $request, ?User $user, string $identifier, string $result): void
    {
        LoginHistory::query()->create([
            'user_id' => $user?->id,
            'login_identifier' => mb_substr($identifier, 0, 150),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'result' => $result,
            'created_at' => now(),
        ]);
    }
}
