<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SocialIdentity;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_strong_password_and_duplicate_email_is_rejected(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $response = $this->post(route('register.store'), [
            'name' => 'Andi Pelanggan',
            'email' => 'andi@repara.local',
            'phone' => '081234567890',
            'password' => 'Aman#2026',
            'privacy_consent' => '1',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'andi@repara.local']);
        $this->assertDatabaseCount('email_verification_tokens', 1);

        auth()->logout();

        $dup = $this->post(route('register.store'), [
            'name' => 'Andi Kedua',
            'email' => 'andi@repara.local',
            'phone' => '081234567891',
            'password' => 'Aman#2026',
            'privacy_consent' => '1',
        ]);

        $dup->assertSessionHasErrors('email');
    }

    public function test_passwords_are_salted_hashed_and_different_for_same_input(): void
    {
        $userA = User::query()->create([
            'name' => 'User A',
            'email' => 'usera@repara.local',
            'password' => 'Kuat#2026',
        ]);

        $userB = User::query()->create([
            'name' => 'User B',
            'email' => 'userb@repara.local',
            'password' => 'Kuat#2026',
        ]);

        $this->assertNotSame('Kuat#2026', $userA->getRawOriginal('password'));
        $this->assertNotSame($userA->getRawOriginal('password'), $userB->getRawOriginal('password'));
        $this->assertTrue(Hash::check('Kuat#2026', $userA->getRawOriginal('password')));
    }

    public function test_weak_or_common_passwords_are_rejected(): void
    {
        $short = $this->post(route('register.store'), [
            'name' => 'Pendek',
            'email' => 'pendek@repara.local',
            'phone' => '081234567890',
            'password' => '1234',
            'privacy_consent' => '1',
        ]);
        $short->assertSessionHasErrors('password');

        $common = $this->post(route('register.store'), [
            'name' => 'Umum',
            'email' => 'umum@repara.local',
            'phone' => '081234567890',
            'password' => 'Password123',
            'privacy_consent' => '1',
        ]);
        $common->assertSessionHasErrors('password');
    }

    public function test_login_supports_email_and_username_with_neutral_errors(): void
    {
        $user = User::query()->create([
            'name' => 'Siti Login',
            'username' => 'sitilogin',
            'email' => 'siti@repara.local',
            'email_verified_at' => now(),
            'password' => 'Siti#2026',
            'status' => 'active',
        ]);

        $this->post(route('login.attempt'), [
            'login' => 'siti@repara.local',
            'password' => 'Siti#2026',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'login' => 'sitilogin',
            'password' => 'Siti#2026',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));

        $wrongPass = $this->post(route('login.attempt'), [
            'login' => 'siti@repara.local',
            'password' => 'Salah#2026',
        ]);
        $wrongPass->assertSessionHasErrors(['login' => 'Email atau kata sandi salah.']);

        $wrongEmail = $this->post(route('login.attempt'), [
            'login' => 'tidakada@repara.local',
            'password' => 'Siti#2026',
        ]);
        $wrongEmail->assertSessionHasErrors(['login' => 'Email atau kata sandi salah.']);
    }

    public function test_user_inherits_union_of_role_permissions_and_revoke_removes_access(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::query()->create([
            'name' => 'Multi Peran',
            'email' => 'multi@repara.local',
            'password' => 'Multi#2026',
        ]);

        $customer = Role::query()->where('name', 'pelanggan')->firstOrFail();
        $technician = Role::query()->where('name', 'mitra_teknisi')->firstOrFail();

        $user->roles()->attach([$customer->id, $technician->id]);

        $this->assertTrue($user->hasPermission('orders.create'));
        $this->assertTrue($user->hasPermission('orders.diagnose'));

        $user->roles()->detach($technician->id);

        $this->assertTrue($user->hasPermission('orders.create'));
        $this->assertFalse($user->hasPermission('orders.diagnose'));
    }

    public function test_social_identities_allow_multiple_providers_and_block_duplicate_external_id(): void
    {
        $userA = User::query()->create([
            'name' => 'Sosial A',
            'email' => 'sosiala@repara.local',
            'password' => 'Sosial#2026',
        ]);
        $userB = User::query()->create([
            'name' => 'Sosial B',
            'email' => 'sosialb@repara.local',
            'password' => 'Sosial#2026',
        ]);

        SocialIdentity::query()->create([
            'user_id' => $userA->id,
            'provider' => 'google',
            'provider_user_id' => 'g-12345',
            'provider_email' => 'sosiala@gmail.com',
        ]);

        SocialIdentity::query()->create([
            'user_id' => $userA->id,
            'provider' => 'github',
            'provider_user_id' => 'gh-999',
        ]);

        $this->assertCount(2, $userA->socialIdentities);

        $this->expectException(QueryException::class);

        SocialIdentity::query()->create([
            'user_id' => $userB->id,
            'provider' => 'google',
            'provider_user_id' => 'g-12345',
        ]);
    }

    public function test_security_headers_and_csp_are_present(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("script-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }
}
