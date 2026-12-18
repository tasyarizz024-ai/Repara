<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    public function logoutAllSessions(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Semua sesi perangkat telah diakhiri. Silakan masuk kembali.');
    }
}
