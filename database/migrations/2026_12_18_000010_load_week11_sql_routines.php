<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $files = [
            database_path('sql/functions/fn_valid_imei.sql'),
            database_path('sql/functions/fn_valid_phone.sql'),
            database_path('sql/procedures/sp_next_doc_number.sql'),
            database_path('sql/triggers/trg_service_request_items_total.sql'),
        ];

        foreach ($files as $file) {
            DB::unprepared((string) file_get_contents($file));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_request_items_ai_total');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_request_items_au_total');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_request_items_ad_total');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_next_doc_number');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_valid_phone');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_valid_imei');
    }
};
