<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\EmailOutbox;
use App\Models\ExternalApiCache;
use App\Models\Organization;
use App\Models\User;
use App\Services\EmailOutboxService;
use App\Services\GeocodingService;
use App\Services\NotificationPreferenceService;
use App\Services\ServiceRequestService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class Week12RemainingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_key_stores_only_hash_and_revocation_blocks_access_immediately(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();

        $res = $this->actingAs($budi)->post(route('account.api-keys.store'), [
            'name' => 'Integrasi Laptop',
        ]);

        $res->assertRedirect(route('account.api-keys.index'));
        $plainKey = (string) session('new_api_key');
        $this->assertStringStartsWith('rpr_', $plainKey);

        $record = ApiKey::query()->firstOrFail();
        $this->assertSame(hash('sha256', $plainKey), $record->key_hash);
        $this->assertNotSame($plainKey, $record->key_hash);

        auth()->logout();

        $this->withHeader('X-Api-Key', $plainKey)
            ->getJson('/api/v1/devices')
            ->assertOk();

        $this->actingAs($budi)
            ->delete(route('account.api-keys.destroy', $record))
            ->assertRedirect(route('account.api-keys.index'));

        auth()->logout();

        $this->withHeader('X-Api-Key', $plainKey)
            ->getJson('/api/v1/devices')
            ->assertStatus(401);
    }

    public function test_print_service_request_matches_saved_data_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $other = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'lampung-gadget-care')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $device = Device::query()->create([
            'user_id' => $budi->id,
            'model_id' => $model->id,
            'nickname' => 'HP Budi',
        ]);

        $order = app(ServiceRequestService::class)->createWithItems(
            $budi->id,
            $org->id,
            $device->id,
            null,
            'Layar retak',
            [
                [
                    'item_type' => 'service',
                    'description' => 'Ganti layar LCD',
                    'qty' => 1,
                    'unit_price' => 420000,
                ],
            ]
        );

        $this->actingAs($other)
            ->get(route('service-requests.print', $order))
            ->assertForbidden();

        $first = $this->actingAs($budi)
            ->get(route('service-requests.print', $order))
            ->assertOk()
            ->assertSee($order->doc_no)
            ->assertSee('Ganti layar LCD')
            ->assertSee('420.000');

        $second = $this->actingAs($budi)
            ->get(route('service-requests.print', $order))
            ->assertOk();

        $this->assertSame($first->getContent(), $second->getContent());
        $this->assertSame($order->doc_no, $order->fresh()->doc_no);
    }

    public function test_email_outbox_handles_failure_without_throwing_and_prevents_double_send(): void
    {
        $service = app(EmailOutboxService::class);
        $okMail = $service->queue('ok@repara.local', 'Status Pesanan', 'Pesanan selesai.');
        $failMail = $service->queue('fail@repara.local', 'Tagihan', 'Isi email');

        $summary = $service->processPending(function (EmailOutbox $row): void {
            if ($row->recipient_email === 'fail@repara.local') {
                throw new RuntimeException('SMTP timeout');
            }
        });

        $this->assertSame(1, $summary['sent']);
        $this->assertSame(1, $summary['failed']);
        $this->assertSame('sent', $okMail->fresh()->status);
        $this->assertSame('failed', $failMail->fresh()->status);
        $this->assertSame('SMTP timeout', $failMail->fresh()->last_error);

        $secondRun = $service->processPending();
        $this->assertSame(0, $secondRun['sent']);
        $this->assertSame(1, $okMail->fresh()->attempts);
    }

    public function test_geocoding_uses_cache_and_survives_external_outage(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::sequence()
                ->push([['lat' => '-5.3971400', 'lon' => '105.2667920', 'display_name' => 'Bandar Lampung']], 200)
                ->push([], 503),
        ]);

        $geo = app(GeocodingService::class);

        $first = $geo->geocode('Jl. ZA Pagar Alam, Bandar Lampung');
        $this->assertTrue($first['ok']);
        $this->assertFalse($first['cached']);
        $this->assertSame(-5.39714, $first['lat']);

        $second = $geo->geocode('Jl. ZA Pagar Alam, Bandar Lampung');
        $this->assertTrue($second['ok']);
        $this->assertTrue($second['cached']);
        Http::assertSentCount(1);

        ExternalApiCache::query()->delete();
        $outage = $geo->geocode('Alamat Baru Saat Mati');
        $this->assertFalse($outage['ok']);
    }

    public function test_notification_preferences_respect_user_opt_out(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $notifService = app(NotificationPreferenceService::class);

        $this->assertTrue($notifService->isInAppEnabled($budi, 'status_update'));
        $sent1 = $notifService->notifyUser($budi, 'status_update', 'Update 1', 'Diproses');
        $this->assertNotNull($sent1);

        $this->actingAs($budi)->postJson(route('notifications.preferences.update'), [
            'notification_type' => 'status_update',
            'in_app_enabled' => false,
            'email_enabled' => true,
        ])->assertOk();

        $sent2 = $notifService->notifyUser($budi, 'status_update', 'Update 2', 'Tidak terkirim');
        $this->assertNull($sent2);
    }

    public function test_responsive_pages_contain_mobile_viewport_and_skip_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('name="viewport"', false)
            ->assertSee('Lewati ke konten');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="viewport"', false)
            ->assertSee('Lewati ke konten');
    }
}
