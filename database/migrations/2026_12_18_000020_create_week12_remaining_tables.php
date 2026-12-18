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
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('name', 80);
            $table->char('key_hash', 64)->unique();
            $table->string('key_prefix', 16);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('email_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_email', 150);
            $table->string('subject', 180);
            $table->text('body');
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE email_outbox ADD CONSTRAINT chk_email_outbox_status CHECK (status IN ('pending', 'processing', 'sent', 'failed'))");

        Schema::create('external_api_cache', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->char('cache_key', 64)->unique();
            $table->json('payload');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('notification_type', 40);
            $table->boolean('in_app_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'notification_type'], 'uq_notif_pref_user_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('external_api_cache');
        Schema::dropIfExists('email_outbox');
        Schema::dropIfExists('api_keys');
    }
};
