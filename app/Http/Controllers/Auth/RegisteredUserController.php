<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\EmailVerificationToken;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request): RedirectResponse
    {
        $plainToken = Str::random(64);

        $user = DB::transaction(function () use ($request, $plainToken): User {
            $created = User::query()->create([
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->lower()->toString(),
                'phone' => $request->string('phone')->toString(),
                'password' => $request->string('password')->toString(),
                'status' => 'active',
            ]);

            $customerRole = Role::query()->where('name', 'pelanggan')->first();
            if ($customerRole) {
                $created->roles()->attach($customerRole->id);
            }

            EmailVerificationToken::query()->create([
                'user_id' => $created->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addMinutes(60),
                'created_at' => now(),
            ]);

            return $created;
        });

        $verifyUrl = route('verification.verify', ['token' => $plainToken]);
        Log::info("Tautan verifikasi email untuk {$user->email}: {$verifyUrl}");

        return redirect()
            ->route('login')
            ->with('status', 'Pendaftaran berhasil. Silakan verifikasi email Anda sebelum masuk.');
    }
}
