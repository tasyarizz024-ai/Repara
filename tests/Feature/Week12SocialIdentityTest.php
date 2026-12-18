<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SocialIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Week12SocialIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_linking_google_keeps_the_current_user_and_records_the_action(): void
    {
        $user = $this->createUser('link@repara.local', 'Aman#2026');

        $start = $this->actingAs($user)->get(route('account.social.google.link'));
        parse_str((string) parse_url($start->headers->get('Location'), PHP_URL_QUERY), $callbackParameters);

        $this->get(route('auth.google.callback', $callbackParameters))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Akun Google berhasil ditautkan.');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_identities', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-sub-demo-001',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'social_identity_linked',
        ]);
    }

    public function test_google_identity_linked_to_another_user_is_not_taken_over(): void
    {
        $owner = $this->createUser('owner@repara.local', 'Aman#2026');
        $attemptingUser = $this->createUser('attempt@repara.local', 'Aman#2026');
        SocialIdentity::query()->create([
            'user_id' => $owner->id,
            'provider' => 'google',
            'provider_user_id' => 'google-sub-demo-001',
            'provider_email' => 'owner-google@repara.local',
        ]);

        $this->actingAs($attemptingUser)
            ->withSession(['oauth_google_link_state' => 'valid-link-state'])
            ->get(route('auth.google.callback', [
                'state' => 'valid-link-state',
                'sub' => 'google-sub-demo-001',
                'email' => 'owner-google@repara.local',
                'name' => 'Pemilik Google',
            ]))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('social');

        $this->assertAuthenticatedAs($attemptingUser);
        $this->assertSame($owner->id, SocialIdentity::query()->where('provider_user_id', 'google-sub-demo-001')->value('user_id'));
        $this->assertSame(0, $attemptingUser->socialIdentities()->count());
    }

    public function test_last_social_identity_requires_a_local_password_before_unlinking(): void
    {
        $user = $this->createUser('oauth-only@repara.local', null);
        $identity = $this->createIdentity($user);

        $this->actingAs($user)
            ->from(route('home'))
            ->delete(route('account.social-identities.unlink', $identity))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('social');

        $this->assertDatabaseHas('social_identities', ['id' => $identity->id]);

        $user->forceFill(['password' => 'Aman#2026'])->save();

        $this->actingAs($user)
            ->from(route('home'))
            ->delete(route('account.social-identities.unlink', $identity))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Akun sosial berhasil dilepas.');

        $this->assertDatabaseMissing('social_identities', ['id' => $identity->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'social_identity_unlinked',
        ]);
    }

    public function test_user_cannot_unlink_another_users_social_identity(): void
    {
        $owner = $this->createUser('identity-owner@repara.local', 'Aman#2026');
        $otherUser = $this->createUser('identity-other@repara.local', 'Aman#2026');
        $identity = $this->createIdentity($owner);

        $this->actingAs($otherUser)
            ->delete(route('account.social-identities.unlink', $identity))
            ->assertForbidden();

        $this->assertDatabaseHas('social_identities', ['id' => $identity->id, 'user_id' => $owner->id]);
    }

    private function createUser(string $email, ?string $password): User
    {
        return User::query()->create([
            'name' => 'Akun Sosial',
            'email' => $email,
            'email_verified_at' => now(),
            'password' => $password,
            'status' => 'active',
        ]);
    }

    private function createIdentity(User $user): SocialIdentity
    {
        return SocialIdentity::query()->create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-sub-'.$user->id,
            'provider_email' => 'provider-'.$user->id.'@repara.local',
        ]);
    }
}
