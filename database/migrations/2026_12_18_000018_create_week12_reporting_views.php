<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'v_service_request_report.sql',
            'v_service_request_recaps.sql',
            'v_service_request_rankings.sql',
        ] as $file) {
            DB::unprepared((string) file_get_contents(database_path('sql/views/'.$file)));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_service_request_rankings');
        DB::unprepared('DROP VIEW IF EXISTS v_service_request_recaps');
        DB::unprepared('DROP VIEW IF EXISTS v_service_request_report');
    }
};
