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
        Schema::create('service_request_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('technician_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['service_request_id', 'technician_id'], 'uq_request_technician_assignment');
            $table->index(['organization_id', 'technician_id', 'service_request_id'], 'idx_assignment_org_technician_request');
        });

        DB::unprepared((string) file_get_contents(database_path('sql/triggers/trg_service_request_assignments_validate.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_request_assignments_bi_validate');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_request_assignments_bu_validate');
        Schema::dropIfExists('service_request_assignments');
    }
};
