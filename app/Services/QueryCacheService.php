<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class QueryCacheService
{
    public function remember(string $key, int $ttlSeconds, callable $callback): array
    {
        $hash = hash('sha256', $key);
        $cached = DB::table('query_cache')
            ->where('cache_key', $hash)
            ->whereNull('invalidated_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($cached) {
            return [
                'cached' => true,
                'data' => json_decode((string) $cached->payload, true),
            ];
        }

        $data = $callback();

        DB::table('query_cache')->updateOrInsert(
            ['cache_key' => $hash],
            [
                'payload' => json_encode($data, JSON_THROW_ON_ERROR),
                'expires_at' => now()->addSeconds($ttlSeconds),
                'invalidated_at' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return [
            'cached' => false,
            'data' => $data,
        ];
    }

    public function invalidate(string $key): void
    {
        DB::table('query_cache')
            ->where('cache_key', hash('sha256', $key))
            ->update(['invalidated_at' => now(), 'updated_at' => now()]);
    }
}
