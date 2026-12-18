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
        Schema::create('query_cache', function (Blueprint $table) {
            $table->id();
            $table->char('cache_key', 64)->unique();
            $table->json('payload');
            $table->timestamp('expires_at')->index();
            $table->timestamp('invalidated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('description', 255);
            $table->json('allowed_roles');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('ai_tools')->insert([
            [
                'name' => 'cek_status_pesanan',
                'description' => 'Memeriksa status pesanan milik pelanggan.',
                'allowed_roles' => json_encode(['pelanggan', 'mitra_teknisi', 'mitra_pemilik', 'admin']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'cek_garansi',
                'description' => 'Memeriksa status garansi pesanan.',
                'allowed_roles' => json_encode(['pelanggan', 'admin']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'cari_mitra',
                'description' => 'Mencari mitra servis terverifikasi.',
                'allowed_roles' => json_encode(['pelanggan', 'admin']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('url', 255);
            $table->string('secret', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_endpoint_id')
                ->constrained('webhook_endpoints')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('event_name', 80);
            $table->json('payload');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('last_status_code')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('attachment_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attachment_id')
                ->constrained('attachments')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedInteger('version_number');
            $table->string('path', 255);
            $table->string('mime_type', 80);
            $table->unsignedBigInteger('size_bytes');
            $table->boolean('is_current')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['attachment_id', 'version_number'], 'uq_attachment_version');
        });

        DB::unprepared((string) file_get_contents(database_path('sql/views/v_ai_views.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_ai_failure_stats');
        DB::unprepared('DROP VIEW IF EXISTS v_ai_orders_summary');
        Schema::dropIfExists('attachment_versions');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('ai_tools');
        Schema::dropIfExists('query_cache');
    }
};
