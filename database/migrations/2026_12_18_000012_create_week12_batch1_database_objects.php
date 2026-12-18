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
        Schema::create('estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->decimal('service_amount', 14, 2)->default(0);
            $table->decimal('parts_amount', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 30)->default('draft');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['service_request_id', 'status']);
        });

        DB::statement('ALTER TABLE estimates ADD CONSTRAINT chk_estimates_amounts CHECK (service_amount >= 0 AND parts_amount >= 0 AND discount_amount >= 0 AND total_amount >= 0)');
        DB::statement("ALTER TABLE estimates ADD CONSTRAINT chk_estimates_status CHECK (status IN ('draft', 'pending', 'approved', 'rejected'))");

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('estimate_id')
                ->constrained('estimates')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('service_request_item_id')
                ->constrained('service_request_items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('spare_part_id')
                ->constrained('spare_parts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedInteger('qty');
            $table->string('status', 20)->default('reserved');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['estimate_id', 'service_request_item_id'], 'uq_reservation_estimate_item');
            $table->index(['spare_part_id', 'status', 'expires_at'], 'idx_reservation_part_status_expiry');
        });

        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT chk_stock_reservations_qty CHECK (qty > 0)');
        DB::statement("ALTER TABLE stock_reservations ADD CONSTRAINT chk_stock_reservations_status CHECK (status IN ('reserved', 'released', 'consumed'))");

        Schema::create('service_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('note', 255)->nullable();
            $table->timestamp('changed_at')->useCurrent()->index();

            $table->index(['service_request_id', 'changed_at'], 'idx_status_history_request_time');
        });

        $files = [
            database_path('sql/functions/fn_hitung_biaya.sql'),
            database_path('sql/views/v_device_category_tree.sql'),
            database_path('sql/views/v_role_inherited_permissions.sql'),
            database_path('sql/triggers/trg_device_categories_prevent_cycle.sql'),
            database_path('sql/triggers/trg_roles_prevent_cycle.sql'),
            database_path('sql/triggers/trg_week12_audit.sql'),
            database_path('sql/procedures/sp_setujui_estimasi.sql'),
        ];

        foreach ($files as $file) {
            DB::unprepared((string) file_get_contents($file));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_setujui_estimasi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_ai_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_au_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_ad_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_spare_parts_ai_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_spare_parts_au_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_spare_parts_ad_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_requests_ai_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_requests_au_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_requests_ad_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_roles_bu_prevent_cycle');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_roles_bi_prevent_cycle');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_device_categories_bu_prevent_cycle');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_device_categories_bi_prevent_cycle');
        DB::unprepared('DROP VIEW IF EXISTS v_role_inherited_permissions');
        DB::unprepared('DROP VIEW IF EXISTS v_device_category_tree');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_hitung_biaya');

        Schema::dropIfExists('service_status_history');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('estimates');
    }
};
