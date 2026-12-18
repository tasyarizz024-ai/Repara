<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SlowQueryMonitorService
{
    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $vars = DB::select("SHOW VARIABLES WHERE Variable_name IN ('slow_query_log', 'long_query_time', 'slow_query_log_file')");
        $map = [];
        foreach ($vars as $row) {
            $map[$row->Variable_name] = $row->Value;
        }

        $slowCountRow = DB::selectOne("SHOW GLOBAL STATUS LIKE 'Slow_queries'");

        return [
            'slow_query_log' => $map['slow_query_log'] ?? 'OFF',
            'long_query_time' => $map['long_query_time'] ?? null,
            'slow_query_log_file' => $map['slow_query_log_file'] ?? null,
            'slow_queries_total' => (int) ($slowCountRow->Value ?? 0),
        ];
    }
}
