<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExternalApiCache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeocodingService
{
    /**
     * @return array{ok: bool, lat: float|null, lng: float|null, display_name: string|null, cached: bool}
     */
    public function geocode(string $address, int $ttlHours = 24): array
    {
        $normalized = mb_strtolower(trim($address));
        $cacheKey = hash('sha256', "nominatim:{$normalized}");

        $cached = ExternalApiCache::query()
            ->where('cache_key', $cacheKey)
            ->where('expires_at', '>', now())
            ->first();

        if ($cached) {
            $payload = $cached->payload;

            return [
                'ok' => true,
                'lat' => isset($payload['lat']) ? (float) $payload['lat'] : null,
                'lng' => isset($payload['lng']) ? (float) $payload['lng'] : null,
                'display_name' => $payload['display_name'] ?? null,
                'cached' => true,
            ];
        }

        try {
            $response = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'REPARA-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $address,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if (! $response->successful()) {
                return ['ok' => false, 'lat' => null, 'lng' => null, 'display_name' => null, 'cached' => false];
            }

            $first = $response->json('0');
            if (! is_array($first) || ! isset($first['lat'], $first['lon'])) {
                return ['ok' => false, 'lat' => null, 'lng' => null, 'display_name' => null, 'cached' => false];
            }

            $payload = [
                'lat' => (float) $first['lat'],
                'lng' => (float) $first['lon'],
                'display_name' => (string) ($first['display_name'] ?? $address),
            ];

            ExternalApiCache::query()->updateOrCreate(
                ['cache_key' => $cacheKey],
                [
                    'provider' => 'nominatim',
                    'payload' => $payload,
                    'expires_at' => now()->addHours($ttlHours),
                ]
            );

            return [
                'ok' => true,
                'lat' => $payload['lat'],
                'lng' => $payload['lng'],
                'display_name' => $payload['display_name'],
                'cached' => false,
            ];
        } catch (Throwable) {
            return ['ok' => false, 'lat' => null, 'lng' => null, 'display_name' => null, 'cached' => false];
        }
    }
}
