<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\SocialIdentity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function link(Request $request): RedirectResponse
    {
        $state = Str::random(32);
        $request->session()->put('oauth_google_link_state', $state);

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

        $linking = $request->session()->has('oauth_google_link_state');
        $expectedState = $linking
            ? $request->session()->pull('oauth_google_link_state')
            : $request->session()->pull('oauth_google_state');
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

        if ($linking) {
            return $this->completeLink($request, $providerUserId, $email);
        }

        $existingLocal = User::query()->where('email', $email)->first();
        $alreadyLinked = SocialIdentity::query()
            ->where('provider', 'google')
            ->where('provider_user_id', $providerUserId)
            ->exists();

        if ($existingLocal && ! $alreadyLinked) {
            $request->session()->put('pending_social_merge', [
                'user_id' => $existingLocal->id,
                'provider' => 'google',
                'provider_user_id' => $providerUserId,
                'provider_email' => $email,
            ]);

            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Email sudah terdaftar. Konfirmasikan kata sandi akun lama Anda untuk menautkan akun Google.']);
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

    public function confirmMerge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $pending = $request->session()->get('pending_social_merge');
        if (! is_array($pending) || empty($pending['user_id'])) {
            return redirect()->route('login')->withErrors(['login' => 'Tidak ada permintaan penggabungan akun yang aktif.']);
        }

        $user = User::query()->findOrFail((int) $pending['user_id']);
        if (! $user->password || ! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi akun lama tidak sesuai.']);
        }

        $request->session()->forget('pending_social_merge');

        SocialIdentity::query()->create([
            'user_id' => $user->id,
            'provider' => $pending['provider'],
            'provider_user_id' => $pending['provider_user_id'],
            'provider_email' => $pending['provider_email'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Akun Google berhasil digabungkan setelah verifikasi sandi.');
    }

    public function unlink(Request $request, SocialIdentity $socialIdentity): RedirectResponse
    {
        $user = $request->user();
        abort_unless($socialIdentity->user_id === $user->id, 403);

        if ($user->password === null && $user->socialIdentities()->count() <= 1) {
            return back()->withErrors([
                'social' => 'Tambahkan kata sandi atau tautkan metode masuk lain sebelum melepas akun sosial terakhir.',
            ]);
        }

        DB::transaction(function () use ($socialIdentity, $user): void {
            $provider = $socialIdentity->provider;
            $socialIdentity->delete();

            ActivityLog::query()->create([
                'user_id' => $user->id,
                'page' => '/account/social-identities',
                'action' => 'social_identity_unlinked',
                'metadata' => ['provider' => $provider],
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Akun sosial berhasil dilepas.');
    }

    private function completeLink(Request $request, string $providerUserId, string $email): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login')->withErrors([
                'login' => 'Masuk kembali sebelum menautkan akun sosial.',
            ]);
        }

        $linked = DB::transaction(function () use ($user, $providerUserId, $email): bool {
            $identity = SocialIdentity::query()
                ->where('provider', 'google')
                ->where('provider_user_id', $providerUserId)
                ->lockForUpdate()
                ->first();

            if ($identity && $identity->user_id !== $user->id) {
                return false;
            }

            $existingProvider = $user->socialIdentities()
                ->where('provider', 'google')
                ->first();
            if ($existingProvider && $existingProvider->provider_user_id !== $providerUserId) {
                return false;
            }

            if (! $identity) {
                SocialIdentity::query()->create([
                    'user_id' => $user->id,
                    'provider' => 'google',
                    'provider_user_id' => $providerUserId,
                    'provider_email' => $email,
                ]);

                ActivityLog::query()->create([
                    'user_id' => $user->id,
                    'page' => '/account/social-identities',
                    'action' => 'social_identity_linked',
                    'metadata' => ['provider' => 'google'],
                    'created_at' => now(),
                ]);
            }

            return true;
        });

        if (! $linked) {
            return redirect()->route('home')->withErrors([
                'social' => 'Akun Google sudah tertaut ke akun lain atau akun ini sudah memiliki identitas Google.',
            ]);
        }

        return redirect()->route('home')->with('status', 'Akun Google berhasil ditautkan.');
    }
}
