<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Week12SessionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_session_driver_persists_expiry_and_discards_expired_payloads(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        $manager = app('session');
        $manager->forgetDrivers();
        $store = $manager->driver('database');

        $activeId = Str::random(40);
        $store->setId($activeId);
        $store->start();
        $store->put('session_marker', 'active');
        $store->save();

        $activeSession = DB::table('sessions')->where('id', $activeId)->first();
        $this->assertNotNull($activeSession->expires_at);
        $this->assertTrue(now()->lt($activeSession->expires_at));

        $expiredId = Str::random(40);
        DB::table('sessions')->insert([
            'id' => $expiredId,
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(serialize(['session_marker' => 'stale'])),
            'last_activity' => now()->timestamp,
            'expires_at' => now()->subSecond(),
        ]);

        $manager->forgetDrivers();
        $expiredStore = $manager->driver('database');
        $expiredStore->setId($expiredId);
        $expiredStore->start();
        $this->assertNull($expiredStore->get('session_marker'));
    }

    public function test_logout_all_ends_only_the_authenticated_users_sessions(): void
    {
        $user = $this->createUser('sessions-owner@repara.local');
        $otherUser = $this->createUser('sessions-other@repara.local');
        $user->forceFill(['remember_token' => 'old-recaller-token'])->save();
        $ownedSessionIds = [Str::random(40), Str::random(40)];
        $otherSessionId = Str::random(40);

        foreach ($ownedSessionIds as $sessionId) {
            $this->insertSession($sessionId, $user->id);
        }
        $this->insertSession($otherSessionId, $otherUser->id);

        $this->actingAs($user)
            ->post(route('account.sessions.logout-all'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Semua sesi perangkat telah diakhiri. Silakan masuk kembali.');

        $this->assertGuest();
        $this->assertNotSame('old-recaller-token', $user->fresh()->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => $otherSessionId, 'user_id' => $otherUser->id]);
    }

    public function test_logout_all_requires_authentication(): void
    {
        $this->post(route('account.sessions.logout-all'))
            ->assertRedirect(route('login'));
    }

    private function createUser(string $email): User
    {
        return User::query()->create([
            'name' => 'Pengguna Sesi',
            'email' => $email,
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
    }

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
            'expires_at' => now()->addHour(),
        ]);
    }
}
