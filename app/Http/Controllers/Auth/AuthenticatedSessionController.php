<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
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

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Email atau kata sandi salah.']);
        }

        if ($user->status !== 'active') {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Akun tidak aktif atau sedang dikunci.']);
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
}
