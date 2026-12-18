<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class Week12PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_uses_a_64_character_token_stored_as_a_hash_and_resets_once(): void
    {
        Notification::fake();
        $user = $this->createUser();
        $plainToken = null;

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'Jika email terdaftar, tautan atur ulang akan dikirim ke kotak masuk Anda.');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$plainToken): bool {
            $plainToken = $notification->token;

            return strlen($notification->token) === 64;
        });

        $storedToken = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertIsString($plainToken);
        $this->assertNotSame($plainToken, $storedToken);
        $this->assertTrue(Hash::check($plainToken, $storedToken));

        $this->get(route('password.reset', ['token' => $plainToken, 'email' => $user->email]))
            ->assertOk()
            ->assertViewIs('auth.reset-password');

        $this->post(route('password.update'), [
            'email' => $user->email,
            'password' => 'BaruAman#2026',
            'password_confirmation' => 'BaruAman#2026',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('BaruAman#2026', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->get(route('password.reset', ['token' => $plainToken, 'email' => $user->email]))->assertOk();
        $this->post(route('password.update'), [
            'email' => $user->email,
            'password' => 'LainAman#2026',
            'password_confirmation' => 'LainAman#2026',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('BaruAman#2026', $user->fresh()->password));
    }

    public function test_expired_reset_token_is_rejected_after_thirty_minutes(): void
    {
        $user = $this->createUser();
        $plainToken = Password::broker()->createToken($user);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(31)]);

        $this->get(route('password.reset', ['token' => $plainToken, 'email' => $user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'email' => $user->email,
            'password' => 'BaruAman#2026',
            'password_confirmation' => 'BaruAman#2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('LamaAman#2026', $user->fresh()->password));
    }

    public function test_unknown_email_receives_the_same_neutral_reset_response(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'tidak-ada@repara.local']);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Jika email terdaftar, tautan atur ulang akan dikirim ke kotak masuk Anda.');
        Notification::assertNothingSent();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'name' => 'Pemulihan Akun',
            'email' => 'reset@repara.local',
            'email_verified_at' => now(),
            'password' => 'LamaAman#2026',
            'status' => 'active',
        ]);
    }
}
