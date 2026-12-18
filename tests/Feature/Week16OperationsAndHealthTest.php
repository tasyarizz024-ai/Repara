<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\ErrorMonitorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use RuntimeException;
use Tests\TestCase;

class Week16OperationsAndHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_status_page_is_restricted_to_admin_and_reports_db_failure(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $this->get(route('admin.system-status'))->assertRedirect(route('login'));
        $this->actingAs($budi)->get(route('admin.system-status'))->assertForbidden();

        $this->actingAs($admin)
            ->getJson(route('admin.system-status'))
            ->assertOk()
            ->assertJsonPath('status', 'healthy')
            ->assertJsonPath('database', 'ok');

        Config::set('database.connections.broken_health', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3399',
            'database' => 'non_existent',
            'username' => 'invalid',
            'password' => 'invalid',
        ]);
        Config::set('database.health_connection', 'broken_health');

        $this->actingAs($admin)
            ->getJson(route('admin.system-status'))
            ->assertStatus(503)
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('database', 'down');
    }

    public function test_error_monitor_logs_error_and_notifies_admin_without_leaking_secrets(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $log = app(ErrorMonitorService::class)->report(
            new RuntimeException('Koneksi gagal password=RahasiaSuper123'),
            'PaymentController@webhook'
        );

        $this->assertStringNotContainsString('RahasiaSuper123', $log->message);
        $this->assertStringContainsString('[REDACTED]', $log->message);

        $notif = AppNotification::query()
            ->where('user_id', $admin->id)
            ->where('type', 'error_alert')
            ->first();

        $this->assertNotNull($notif);
        $this->assertStringNotContainsString('RahasiaSuper123', $notif->body);
    }
}
