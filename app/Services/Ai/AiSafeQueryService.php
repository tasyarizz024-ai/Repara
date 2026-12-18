<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AiSafeQueryService
{
    /** @var array<int, string> */
    private const ALLOWED_VIEWS = [
        'v_ai_orders_summary',
        'v_ai_failure_stats',
    ];

    /**
     * @return array<int, object>
     */
    public function executeSafeSelect(User $user, string $sql): array
    {
        $trimmed = trim($sql);

        if (! preg_match('/^SELECT\s+/i', $trimmed)) {
            throw new InvalidArgumentException('Hanya kueri SELECT yang diizinkan.');
        }

        if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|CREATE|GRANT|REVOKE|CALL|INTO\s+OUTFILE)\b/i', $trimmed)) {
            throw new InvalidArgumentException('Perintah pengubah data ditolak.');
        }

        if (str_contains($trimmed, ';')) {
            throw new InvalidArgumentException('Kueri bertingkat dengan titik koma ditolak.');
        }

        preg_match_all('/\b(?:FROM|JOIN)\s+`?([a-zA-Z0-9_]+)`?/i', $trimmed, $matches);
        $referenced = $matches[1] ?? [];
        if (count($referenced) === 0) {
            throw new InvalidArgumentException('Sumber view harus disebutkan secara eksplisit.');
        }

        foreach ($referenced as $viewName) {
            if (! in_array(strtolower($viewName), self::ALLOWED_VIEWS, true)) {
                throw new InvalidArgumentException("Akses ke tabel/view '{$viewName}' tidak diizinkan.");
            }
        }

        $connection = DB::connection()->getName();

        return DB::connection($connection)->select($trimmed);
    }
}
