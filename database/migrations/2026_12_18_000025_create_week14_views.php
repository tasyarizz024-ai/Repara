<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared((string) file_get_contents(database_path('sql/views/v_week14_layered_orders.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_partner_orders');
        DB::unprepared('DROP VIEW IF EXISTS v_customer_orders');
    }
};
