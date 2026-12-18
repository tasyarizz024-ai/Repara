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
        Schema::create('master_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')
                ->constrained('services')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedInteger('version_number');
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->json('snapshot');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['service_id', 'version_number'], 'uq_master_versions_service_version');
            $table->index(['service_id', 'created_at'], 'idx_master_versions_service_created');
        });

        DB::unprepared((string) file_get_contents(database_path('sql/triggers/trg_services_au_master_versions.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_services_au_master_versions');
        Schema::dropIfExists('master_versions');
    }
};
