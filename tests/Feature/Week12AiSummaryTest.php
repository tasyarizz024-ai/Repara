<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiCallLog;
use App\Models\AiSummary;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Week12AiSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_is_cached_until_source_content_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $serviceRequest = $this->createRequest($customer);

        $first = $this->actingAs($customer)
            ->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary')
            ->assertCreated()
            ->assertJsonPath('cached', false);
        $summaryId = $first->json('data.id');

        $this->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary')
            ->assertOk()
            ->assertJsonPath('cached', true)
            ->assertJsonPath('data.id', $summaryId);

        $this->assertSame(1, AiSummary::query()->where('service_request_id', $serviceRequest->id)->count());
        $this->assertSame(1, AiCallLog::query()->where('feature_code', 'document_summary')->count());

        $serviceRequest->update(['complaint' => 'Laptop tidak menyala setelah terkena cairan.']);
        $this->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary')
            ->assertCreated()
            ->assertJsonPath('cached', false);

        $this->assertSame(2, AiSummary::query()->where('service_request_id', $serviceRequest->id)->count());
        $this->assertSame(2, AiCallLog::query()->where('feature_code', 'document_summary')->count());
    }

    public function test_user_can_mark_summary_inaccurate_and_feedback_is_logged(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $serviceRequest = $this->createRequest($customer);
        $summaryId = $this->actingAs($customer)
            ->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary')
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary-feedback', [
            'summary_id' => $summaryId,
            'is_accurate' => false,
        ])->assertOk()->assertJsonPath('data.is_accurate', false);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $customer->id,
            'action' => 'rate_ai_summary',
        ]);
    }

    public function test_other_customer_cannot_generate_or_rate_a_summary_for_request(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $other = User::query()->create([
            'name' => 'Pelanggan Lain',
            'email' => 'summary-other@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
        ]);
        $serviceRequest = $this->createRequest($owner);
        $summary = AiSummary::query()->create([
            'service_request_id' => $serviceRequest->id,
            'source_hash' => hash('sha256', 'snapshot uji'),
            'summary' => 'Ringkasan uji.',
        ]);

        $this->actingAs($other)
            ->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary')
            ->assertForbidden();

        $this->actingAs($other)
            ->postJson('/api/v1/service-requests/'.$serviceRequest->id.'/summary-feedback', [
                'summary_id' => $summary->id,
                'is_accurate' => true,
            ])
            ->assertForbidden();
    }

    private function createRequest(User $customer): ServiceRequest
    {
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $device = Device::query()->create([
            'user_id' => $customer->id,
            'model_id' => DeviceModel::query()->value('id'),
            'nickname' => 'Perangkat ringkasan',
        ]);
        $requestId = DB::table('service_requests')->insertGetId([
            'doc_no' => 'SUMMARY-'.Str::lower(Str::random(12)),
            'customer_id' => $customer->id,
            'organization_id' => $organization->id,
            'device_id' => $device->id,
            'status' => 'diajukan',
            'complaint' => 'Laptop mati mendadak.',
            'total_amount' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('service_request_items')->insert([
            'service_request_id' => $requestId,
            'item_type' => 'service',
            'description' => 'Pemeriksaan laptop',
            'qty' => 1,
            'unit_price' => 50000,
            'subtotal' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ServiceRequest::query()->findOrFail($requestId);
    }
}
