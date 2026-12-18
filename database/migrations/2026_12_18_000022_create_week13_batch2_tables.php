<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('address')->nullable()->after('phone');
            $table->boolean('two_factor_enabled')->default(false)->after('status');
        });

        Schema::create('two_factor_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->char('code_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'expires_at']);
        });

        Schema::create('permission_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('action', 20);
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('status', 20)->default('pending');
            $table->string('reason', 255);
            $table->string('review_note', 255)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE permission_change_requests ADD CONSTRAINT chk_pcr_action CHECK (action IN ('grant', 'revoke'))");
        DB::statement("ALTER TABLE permission_change_requests ADD CONSTRAINT chk_pcr_status CHECK (status IN ('pending', 'approved', 'rejected'))");

        Schema::create('estimate_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estimate_id')
                ->constrained('estimates')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('actor_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('decision', 20);
            $table->string('reason', 255)->nullable();
            $table->timestamp('decided_at')->useCurrent();
        });

        DB::statement("ALTER TABLE estimate_approvals ADD CONSTRAINT chk_ea_decision CHECK (decision IN ('approved', 'rejected'))");

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('payment_type', 20);
            $table->decimal('amount', 14, 2);
            $table->string('status', 30)->default('pending');
            $table->string('provider_ref', 120)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_payments_type CHECK (payment_type IN ('dp', 'final'))");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_payments_status CHECK (status IN ('pending', 'paid', 'failed', 'expired'))");

        Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->foreignId('payment_id')
                ->nullable()
                ->constrained('payments')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('status', 30);
            $table->json('payload');
            $table->timestamp('processed_at')->useCurrent();
        });

        Schema::create('privacy_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('policy_version', 30);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('consented_at')->useCurrent();
        });

        Schema::create('data_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('reason', 255)->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('due_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE data_deletion_requests ADD CONSTRAINT chk_ddr_status CHECK (status IN ('pending', 'approved', 'completed', 'rejected'))");

        DB::unprepared((string) file_get_contents(database_path('sql/procedures/sp_catat_pembayaran.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_catat_pembayaran');
        Schema::dropIfExists('data_deletion_requests');
        Schema::dropIfExists('privacy_consents');
        Schema::dropIfExists('payment_webhooks');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('estimate_approvals');
        Schema::dropIfExists('permission_change_requests');
        Schema::dropIfExists('two_factor_codes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['address', 'two_factor_enabled']);
        });
    }
};
