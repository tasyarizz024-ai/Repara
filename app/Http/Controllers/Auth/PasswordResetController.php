<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink([
            'email' => Str::lower($validated['email']),
        ]);

        return back()->with('status', 'Jika email terdaftar, tautan atur ulang akan dikirim ke kotak masuk Anda.');
    }

    public function create(Request $request): View|RedirectResponse
    {
        $token = $request->query('token');

        if (! is_string($token) || strlen($token) !== 64) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Tautan atur ulang tidak sah atau kedaluwarsa.']);
        }

        $request->session()->put('password_reset_token', $token);

        return view('auth.reset-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', new PasswordPolicy],
        ]);

        $token = $request->session()->pull('password_reset_token');
        if (! is_string($token) || strlen($token) !== 64) {
            return back()->withErrors(['email' => 'Tautan atur ulang tidak sah atau kedaluwarsa.']);
        }

        $status = Password::reset(
            [
                'email' => Str::lower($validated['email']),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $token,
            ],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan atur ulang tidak sah atau kedaluwarsa.']);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.');
    }
}
