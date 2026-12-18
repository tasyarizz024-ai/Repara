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
        Schema::table('service_requests', function (Blueprint $table) {
            $table->timestamp('due_at')->nullable()->after('total_amount')->index();
        });

        Schema::create('approval_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->decimal('min_amount', 14, 2);
            $table->string('required_role', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('service_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('processed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->decimal('total_refund_amount', 14, 2)->default(0);
            $table->string('reason', 255);
            $table->timestamps();
        });

        Schema::create('service_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_return_id')
                ->constrained('service_returns')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('service_request_item_id')
                ->constrained('service_request_items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('spare_part_id')
                ->nullable()
                ->constrained('spare_parts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedInteger('qty_returned');
            $table->decimal('refund_amount', 14, 2);
            $table->timestamps();
        });

        $files = [
            database_path('sql/triggers/trg_estimates_sod.sql'),
            database_path('sql/procedures/sp_batalkan_servis.sql'),
            database_path('sql/procedures/sp_retur_servis.sql'),
            database_path('sql/events/ev_lepas_penahanan_stok.sql'),
            database_path('sql/views/v_service_timeline.sql'),
        ];

        foreach ($files as $file) {
            DB::unprepared((string) file_get_contents($file));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_service_timeline');
        DB::unprepared('DROP EVENT IF EXISTS ev_lepas_penahanan_stok');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_retur_servis');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_batalkan_servis');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_estimates_bu_separation_of_duty');

        Schema::dropIfExists('service_return_items');
        Schema::dropIfExists('service_returns');
        Schema::dropIfExists('approval_rules');

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('due_at');
        });
    }
};
