<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\SocialIdentity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(32);
        $request->session()->put('oauth_google_state', $state);

        // Simulasi OAuth lokal selama kredensial Google Client ID belum diisi
        return redirect()->route('auth.google.callback', [
            'state' => $state,
            'code' => 'demo-google-code',
            'email' => 'google.pelanggan@repara.local',
            'name' => 'Pelanggan Google',
            'sub' => 'google-sub-demo-001',
        ]);
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Masuk dengan Google dibatalkan atau gagal di sisi penyedia.']);
        }

        $expectedState = $request->session()->pull('oauth_google_state');
        if (! $expectedState || $request->string('state')->toString() !== $expectedState) {
            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Sesi OAuth Google tidak sah. Silakan coba lagi.']);
        }

        $providerUserId = trim($request->string('sub')->toString());
        $email = strtolower(trim($request->string('email')->toString()));
        $name = trim($request->string('name')->toString()) ?: 'Pengguna Google';

        if ($providerUserId === '' || $email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Data akun Google tidak lengkap.']);
        }

        $user = DB::transaction(function () use ($providerUserId, $email, $name): User {
            $identity = SocialIdentity::query()
                ->where('provider', 'google')
                ->where('provider_user_id', $providerUserId)
                ->first();

            if ($identity) {
                return $identity->user;
            }

            $existing = User::query()->where('email', $email)->first();
            if (! $existing) {
                $existing = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => null,
                    'status' => 'active',
                ]);

                $customerRole = Role::query()->where('name', 'pelanggan')->first();
                if ($customerRole) {
                    $existing->roles()->attach($customerRole->id);
                }
            } elseif ($existing->email_verified_at === null) {
                $existing->forceFill(['email_verified_at' => now()])->save();
            }

            SocialIdentity::query()->create([
                'user_id' => $existing->id,
                'provider' => 'google',
                'provider_user_id' => $providerUserId,
                'provider_email' => $email,
            ]);

            return $existing;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $target = Route::has('demo.customer') ? route('demo.customer') : route('home');

        return redirect()->to($target)->with('status', 'Berhasil masuk dengan Google.');
    }
}
