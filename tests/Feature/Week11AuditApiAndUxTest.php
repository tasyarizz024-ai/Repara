<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\ErrorLog;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Week11AuditApiAndUxTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_stores_old_and_new_values_and_forbids_delete(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'rina@repara.local')->firstOrFail();

        $audit = AuditLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'update',
            'table_name' => 'brands',
            'row_id' => 1,
            'old_values' => ['name' => 'ASUS'],
            'new_values' => ['name' => 'ASUS Indonesia'],
            'created_at' => now(),
        ]);

        $this->assertDatabaseHas('audit_logs', ['id' => $audit->id, 'action' => 'update']);

        $this->expectException(RuntimeException::class);
        $audit->delete();
    }

    public function test_activity_and_error_logs_are_structured_and_searchable(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        ActivityLog::query()->create([
            'user_id' => $customer->id,
            'page' => '/demo/pelanggan',
            'action' => 'view_dashboard',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        ErrorLog::query()->create([
            'user_id' => $customer->id,
            'level' => 'error',
            'location' => 'ServiceRequestController@store:42',
            'message' => 'Simulasi galat terstruktur',
            'created_at' => now(),
        ]);

        $this->assertSame(1, ActivityLog::query()->where('user_id', $customer->id)->count());
        $this->assertDatabaseHas('error_logs', ['location' => 'ServiceRequestController@store:42']);
    }

    public function test_secure_upload_rejects_disguised_php_file_and_protects_private_images(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $otherCustomer = User::query()->create([
            'name' => 'Pelanggan Lain',
            'email' => 'lain@repara.local',
            'email_verified_at' => now(),
            'password' => 'Lain#2026',
        ]);

        $fakePhpAsJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "hacked"; ?>');

        $this->actingAs($customer)->post(route('attachments.store'), [
            'file' => $fakePhpAsJpg,
            'attachable_type' => 'service_requests',
            'attachable_id' => 1,
        ])->assertSessionHasErrors('file');

        $validImage = UploadedFile::fake()->createWithContent(
            'kerusakan.png',
            (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );

        $this->actingAs($customer)->post(route('attachments.store'), [
            'file' => $validImage,
            'attachable_type' => 'service_requests',
            'attachable_id' => 1,
        ])->assertSessionHasNoErrors();

        $attachment = Attachment::query()->firstOrFail();
        $this->assertNotSame('kerusakan.png', basename($attachment->path));
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($otherCustomer)
            ->get(route('attachments.show', $attachment))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('attachments.show', $attachment))
            ->assertOk();
    }

    public function test_in_app_notifications_are_isolated_per_user_and_track_unread_count(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();

        $notifBudi = AppNotification::query()->create([
            'user_id' => $budi->id,
            'title' => 'Estimasi siap',
            'body' => 'Silakan tinjau estimasi servis.',
            'created_at' => now(),
        ]);

        AppNotification::query()->create([
            'user_id' => $sari->id,
            'title' => 'Pesanan baru',
            'body' => 'Ada permintaan servis masuk.',
            'created_at' => now(),
        ]);

        $this->actingAs($budi)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'items');

        $this->actingAs($sari)
            ->postJson(route('notifications.read', $notifBudi))
            ->assertForbidden();

        $this->actingAs($budi)
            ->postJson(route('notifications.read', $notifBudi))
            ->assertOk();

        $this->actingAs($budi)
            ->getJson(route('notifications.index'))
            ->assertJsonPath('unread_count', 0);
    }

    public function test_rest_api_v1_returns_expected_status_codes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $sari = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $device = Device::query()->create([
            'user_id' => $budi->id,
            'model_id' => $model->id,
            'nickname' => 'Laptop Budi',
        ]);

        $this->getJson('/api/v1/devices')->assertStatus(401);

        $this->actingAs($budi)
            ->getJson('/api/v1/devices')
            ->assertStatus(200);

        $this->actingAs($budi)
            ->postJson('/api/v1/service-requests', [
                'organization_id' => $org->id,
                'device_id' => $device->id,
                'complaint' => 'Mati mendadak',
                'items' => [],
            ])
            ->assertStatus(422);

        $created = $this->actingAs($budi)
            ->postJson('/api/v1/service-requests', [
                'organization_id' => $org->id,
                'device_id' => $device->id,
                'complaint' => 'Mati mendadak',
                'items' => [
                    [
                        'item_type' => 'service',
                        'description' => 'Pemeriksaan awal',
                        'qty' => 1,
                        'unit_price' => 50000,
                    ],
                ],
            ]);

        $created->assertStatus(201);
        $requestId = $created->json('data.id');

        $this->actingAs($budi)
            ->getJson("/api/v1/service-requests/{$requestId}")
            ->assertStatus(200);

        $this->actingAs($sari)
            ->getJson("/api/v1/service-requests/{$requestId}")
            ->assertStatus(200);

        $this->actingAs($budi)
            ->getJson('/api/v1/service-requests/999999')
            ->assertStatus(404);
    }
}
