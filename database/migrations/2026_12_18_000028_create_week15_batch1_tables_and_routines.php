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
            $table->timestamp('storage_fee_billed_at')->nullable()->after('due_at');
        });

        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->char('period_ym', 7);
            $table->string('status', 20)->default('open');
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('closed_at')->nullable();
            $table->string('reopen_reason', 255)->nullable();
            $table->foreignId('reopened_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('reopened_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'period_ym'], 'uq_accounting_period_org_ym');
        });

        DB::statement("ALTER TABLE accounting_periods ADD CONSTRAINT chk_accounting_periods_status CHECK (status IN ('open', 'closed'))");

        Schema::create('summary_daily_revenue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->date('revenue_date');
            $table->unsignedInteger('total_orders')->default(0);
            $table->decimal('total_revenue', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'revenue_date'], 'uq_summary_daily_org_date');
        });

        $files = [
            database_path('sql/triggers/trg_accounting_period_lock.sql'),
            database_path('sql/procedures/sp_tutup_periode.sql'),
            database_path('sql/procedures/sp_rekap_harian.sql'),
            database_path('sql/events/ev_rekap_harian.sql'),
            database_path('sql/procedures/sp_hitung_biaya_penitipan.sql'),
        ];

        foreach ($files as $file) {
            DB::unprepared((string) file_get_contents($file));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_hitung_biaya_penitipan');
        DB::unprepared('DROP EVENT IF EXISTS ev_rekap_harian');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_harian');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tutup_periode');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_payments_bu_periode_terkunci');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_requests_bu_periode_terkunci');

        Schema::dropIfExists('summary_daily_revenue');
        Schema::dropIfExists('accounting_periods');

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('storage_fee_billed_at');
        });
    }
};
