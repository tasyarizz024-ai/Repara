<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\LoginHistory;
use App\Models\SocialIdentity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Week11AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_cannot_login_until_email_verified(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('register.store'), [
            'name' => 'Calon Verif',
            'email' => 'verif@repara.local',
            'phone' => '081234567890',
            'password' => 'Aman#2026',
            'privacy_consent' => '1',
        ])->assertRedirect(route('login'));

        $this->post(route('login.attempt'), [
            'login' => 'verif@repara.local',
            'password' => 'Aman#2026',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        $user = User::query()->where('email', 'verif@repara.local')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->post(route('login.attempt'), [
            'login' => 'verif@repara.local',
            'password' => 'Aman#2026',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_account_locks_after_five_failed_attempts_and_unlocks_after_expiry(): void
    {
        $user = User::query()->create([
            'name' => 'Uji Kunci',
            'email' => 'lock@repara.local',
            'email_verified_at' => now(),
            'password' => 'Kuat#2026',
            'status' => 'active',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'login' => 'lock@repara.local',
                'password' => 'Salah#999',
            ])->assertSessionHasErrors('login');
        }

        $user->refresh();
        $this->assertSame(5, $user->failed_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertSame(1, AppNotification::query()->where('user_id', $user->id)->where('type', 'security')->count());
        $securityNotification = AppNotification::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertStringNotContainsString('Salah#999', $securityNotification->body);
        $this->assertStringNotContainsString('token', strtolower($securityNotification->body));

        $this->post(route('login.attempt'), [
            'login' => 'lock@repara.local',
            'password' => 'Kuat#2026',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertSame(1, AppNotification::query()->where('user_id', $user->id)->where('type', 'security')->count());

        $user->forceFill(['locked_until' => now()->subMinute()])->save();

        $this->post(route('login.attempt'), [
            'login' => 'lock@repara.local',
            'password' => 'Kuat#2026',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame(0, $user->failed_attempts);
        $this->assertNull($user->locked_until);
    }

    public function test_login_histories_record_attempts_and_are_visible_to_owner(): void
    {
        $user = User::query()->create([
            'name' => 'Uji Riwayat',
            'email' => 'history@repara.local',
            'email_verified_at' => now(),
            'password' => 'Kuat#2026',
            'status' => 'active',
        ]);

        $this->post(route('login.attempt'), [
            'login' => 'history@repara.local',
            'password' => 'Salah#2026',
        ]);

        $this->post(route('login.attempt'), [
            'login' => 'history@repara.local',
            'password' => 'Kuat#2026',
        ]);

        $this->assertSame(2, LoginHistory::query()->where('user_id', $user->id)->count());

        $this->actingAs($user)
            ->get(route('account.login-histories'))
            ->assertOk()
            ->assertSee('history@repara.local');
    }

    public function test_user_can_change_password_only_with_valid_current_password(): void
    {
        $user = User::query()->create([
            'name' => 'Uji Sandi',
            'email' => 'pwd@repara.local',
            'email_verified_at' => now(),
            'password' => 'Lama#2026',
            'status' => 'active',
        ]);

        $this->actingAs($user)->post(route('account.password.update'), [
            'current_password' => 'Salah#2026',
            'password' => 'Baru#2026',
            'password_confirmation' => 'Baru#2026',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->post(route('account.password.update'), [
            'current_password' => 'Lama#2026',
            'password' => 'Baru#2026',
            'password_confirmation' => 'Baru#2026',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('Baru#2026', $user->password));
        $this->assertFalse(Hash::check('Lama#2026', $user->password));
    }

    public function test_admin_can_deactivate_and_reactivate_user_with_reason(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.users.toggle-status', $customer), [
            'status' => 'inactive',
            'reason' => 'Terindikasi penyalahgunaan akun',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame('inactive', $customer->status);
        $this->assertSame('Terindikasi penyalahgunaan akun', $customer->deactivation_reason);
        $this->assertSame($admin->id, $customer->deactivated_by);

        $this->post(route('logout'));
        $this->post(route('login.attempt'), [
            'login' => 'budi@repara.local',
            'password' => 'Repara#2026',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_sql_injection_payloads_cannot_bypass_login(): void
    {
        User::query()->create([
            'name' => 'Target',
            'email' => 'target@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);

        $payloads = [
            "' OR '1'='1",
            "target@repara.local' --",
            "' OR 1=1 --",
            "' UNION SELECT 1,2,3 --",
            'admin" OR "1"="1',
        ];

        foreach ($payloads as $payload) {
            $this->post(route('login.attempt'), [
                'login' => $payload,
                'password' => $payload,
            ])->assertSessionHasErrors('login');
            $this->assertGuest();
        }
    }

    public function test_google_oauth_creates_customer_on_first_login_and_handles_cancel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('auth.google.redirect'))->assertRedirect();
        $state = session('oauth_google_state');

        $this->get(route('auth.google.callback', [
            'state' => $state,
            'error' => 'access_denied',
        ]))->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->get(route('auth.google.redirect'));
        $state2 = session('oauth_google_state');

        $this->get(route('auth.google.callback', [
            'state' => $state2,
            'sub' => 'g-sub-999',
            'email' => 'oauth.budi@repara.local',
            'name' => 'OAuth Budi',
        ]))->assertRedirect();

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'oauth.budi@repara.local')->firstOrFail();
        $this->assertTrue($user->roles()->where('name', 'pelanggan')->exists());
        $this->assertDatabaseHas('social_identities', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'g-sub-999',
        ]);

        $this->post(route('logout'));

        $this->get(route('auth.google.redirect'));
        $state3 = session('oauth_google_state');

        $this->get(route('auth.google.callback', [
            'state' => $state3,
            'sub' => 'g-sub-999',
            'email' => 'oauth.budi@repara.local',
            'name' => 'OAuth Budi',
        ]))->assertRedirect();

        $this->assertSame(1, User::query()->where('email', 'oauth.budi@repara.local')->count());
        $this->assertSame(1, SocialIdentity::query()->where('provider_user_id', 'g-sub-999')->count());
    }
}
