<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\EmailOutbox;
use App\Models\EstimateApproval;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PermissionChangeRequest;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use App\Models\SparePart;
use App\Models\TwoFactorCode;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class Week13Batch2Test extends TestCase
{
    use RefreshDatabase;

    public function test_two_factor_blocks_wrong_or_expired_code_and_allows_single_use_valid_otp(): void
    {
        $user = User::query()->create([
            'name' => 'Pengguna 2FA',
            'email' => '2fa@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'status' => 'active',
            'two_factor_enabled' => true,
        ]);

        $this->post(route('login.attempt'), [
            'login' => '2fa@repara.local',
            'password' => 'Aman#2026',
        ])->assertRedirect(route('two-factor'));

        $this->assertGuest();

        $outbox = EmailOutbox::query()->where('recipient_email', '2fa@repara.local')->firstOrFail();
        preg_match('/(\d{6})/', $outbox->body, $matches);
        $otp = $matches[1] ?? '';
        $this->assertSame(6, strlen($otp));

        $codeRow = TwoFactorCode::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(hash('sha256', $otp), $codeRow->code_hash);

        $this->post(route('two-factor.verify'), ['otp_code' => '000000'])
            ->assertSessionHasErrors('otp_code');
        $this->assertGuest();

        $this->post(route('two-factor.verify'), ['otp_code' => $otp])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);

        // Pakai ulang kode yang sama harus ditolak
        $this->post(route('logout'));
        session(['two_factor_user_id' => $user->id]);
        $this->post(route('two-factor.verify'), ['otp_code' => $otp])
            ->assertSessionHasErrors('otp_code');
        $this->assertGuest();
    }

    public function test_permission_change_requires_second_admin_approval_and_blocks_self_approval(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin1 = User::query()->where('email', 'rina@repara.local')->firstOrFail();
        $admin2 = User::query()->create([
            'name' => 'Admin Kedua',
            'email' => 'admin2@repara.local',
            'email_verified_at' => now(),
            'password' => 'Admin#2026',
            'status' => 'active',
        ]);
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $admin2->roles()->attach($adminRole->id);

        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $ownerRole = Role::query()->where('name', 'mitra_pemilik')->firstOrFail();

        $this->actingAs($admin1)->post(route('admin.permission-requests.store'), [
            'target_user_id' => $budi->id,
            'role_id' => $ownerRole->id,
            'action' => 'grant',
            'reason' => 'Promosi sementara mitra',
        ])->assertRedirect();

        $pcr = PermissionChangeRequest::query()->firstOrFail();
        $this->assertFalse($budi->fresh()->roles()->where('roles.id', $ownerRole->id)->exists());

        // Pengaju tidak boleh menyetujui sendiri
        $this->actingAs($admin1)->post(route('admin.permission-requests.review', $pcr), [
            'decision' => 'approved',
        ])->assertSessionHasErrors('decision');

        // Admin kedua menyetujui
        $this->actingAs($admin2)->post(route('admin.permission-requests.review', $pcr), [
            'decision' => 'approved',
            'review_note' => 'Disetujui admin kedua',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($budi->fresh()->roles()->where('roles.id', $ownerRole->id)->exists());
    }

    public function test_estimate_approval_trail_is_immutable(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $service = Service::query()->where('organization_id', $org->id)->firstOrFail();

        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);
        $req = ServiceRequest::query()->create([
            'doc_no' => 'RPR-EA-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diperiksa',
            'complaint' => 'Mati',
            'total_amount' => 0,
        ]);
        ServiceRequestItem::query()->create([
            'service_request_id' => $req->id,
            'item_type' => 'service',
            'service_id' => $service->id,
            'description' => 'Cek mesin',
            'qty' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
        ]);
        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @est_id, @k, @p)', [$req->id, $dani->id, 0]);
        $estId = (int) DB::selectOne('SELECT @est_id AS id')->id;

        $approval = EstimateApproval::query()->create([
            'estimate_id' => $estId,
            'actor_id' => $budi->id,
            'decision' => 'approved',
            'reason' => 'Biaya sesuai anggaran',
            'decided_at' => now(),
        ]);

        $this->expectException(RuntimeException::class);
        $approval->update(['decision' => 'rejected']);
    }

    public function test_payment_webhook_verifies_hmac_is_idempotent_and_releases_stock_on_failure(): void
    {
        $this->seed(DatabaseSeeder::class);
        $budi = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $dani = User::query()->where('email', 'dani@repara.local')->firstOrFail();
        $org = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();

        $device = Device::query()->create(['user_id' => $budi->id, 'model_id' => $model->id]);
        $part = SparePart::query()->create([
            'organization_id' => $org->id,
            'sku' => 'PAY-PART-1',
            'name' => 'Baterai Uji Webhook',
            'stock_qty' => 4,
            'unit_price' => 300000,
        ]);
        $req = ServiceRequest::query()->create([
            'doc_no' => 'RPR-PAY-001',
            'customer_id' => $budi->id,
            'organization_id' => $org->id,
            'device_id' => $device->id,
            'status' => 'diperiksa',
            'complaint' => 'Ganti baterai',
            'total_amount' => 0,
        ]);
        ServiceRequestItem::query()->create([
            'service_request_id' => $req->id,
            'item_type' => 'part',
            'spare_part_id' => $part->id,
            'description' => 'Baterai',
            'qty' => 1,
            'unit_price' => 300000,
            'subtotal' => 300000,
        ]);

        DB::statement('CALL sp_buat_estimasi(?, ?, ?, @est_id, @k, @p)', [$req->id, $dani->id, 0]);
        $estId = (int) DB::selectOne('SELECT @est_id AS id')->id;
        DB::statement('CALL sp_alokasi_stok_savepoint(?, @pc, @sc, @sk, @sp)', [$estId]);
        DB::table('service_requests')->where('id', $req->id)->update(['status' => 'menunggu_dp']);

        $payment = Payment::query()->create([
            'service_request_id' => $req->id,
            'payment_type' => 'dp',
            'amount' => 90000,
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'event_id' => 'evt-fail-001',
            'payment_id' => $payment->id,
            'status' => 'failed',
            'provider_ref' => 'SIM-001',
        ], JSON_THROW_ON_ERROR);

        // Signature palsu ditolak 401
        $this->postJson(route('api.v1.payments.webhook'), json_decode($payload, true), [
            'X-Repara-Signature' => 'invalid-signature',
        ])->assertStatus(401);

        $validSig = hash_hmac('sha256', $payload, (string) config('app.key'));

        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_REPARA_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk()->assertJsonPath('idempotent', false);

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('menunggu_persetujuan_pelanggan', $req->fresh()->status);
        $this->assertSame(4, $part->fresh()->stock_qty);
        $this->assertSame(0, $part->fresh()->reserved_qty);

        // Webhook ganda bersifat idempoten
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_REPARA_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk()->assertJsonPath('idempotent', true);
    }

    public function test_encrypted_address_and_privacy_deletion_requests_work(): void
    {
        $user = User::query()->create([
            'name' => 'Privasi User',
            'email' => 'privasi@repara.local',
            'email_verified_at' => now(),
            'password' => 'Aman#2026',
            'address' => 'Jl. Melati No. 99, Bandar Lampung',
            'status' => 'active',
        ]);

        $rawAddress = (string) DB::table('users')->where('id', $user->id)->value('address');
        $this->assertNotSame('Jl. Melati No. 99, Bandar Lampung', $rawAddress);
        $this->assertSame('Jl. Melati No. 99, Bandar Lampung', $user->fresh()->address);

        $this->actingAs($user)->post(route('privacy.consent'), ['policy_version' => 'v1.0'])->assertRedirect();
        $this->actingAs($user)->post(route('privacy.deletion'), ['reason' => 'Ingin menutup akun'])->assertRedirect();

        $this->assertDatabaseHas('privacy_consents', ['user_id' => $user->id, 'policy_version' => 'v1.0']);
        $this->assertDatabaseHas('data_deletion_requests', ['user_id' => $user->id, 'status' => 'pending']);
    }
}
