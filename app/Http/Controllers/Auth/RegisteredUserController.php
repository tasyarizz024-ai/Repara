<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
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

            return $created;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $target = Route::has('demo.customer') ? route('demo.customer') : route('home');

        return redirect()->to($target)->with('status', 'Akun berhasil dibuat. Selamat datang di REPARA.');
    }
}
