<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class OutboundWebhookService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(int $organizationId, string $eventName, array $payload): int
    {
        $endpoints = DB::table('webhook_endpoints')
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->get();

        $delivered = 0;

        foreach ($endpoints as $endpoint) {
            $body = json_encode([
                'event' => $eventName,
                'data' => $payload,
            ], JSON_THROW_ON_ERROR);

            $signature = hash_hmac('sha256', $body, (string) $endpoint->secret);
            $attempts = 0;
            $status = 'failed';
            $lastCode = null;

            while ($attempts < 3) {
                $attempts++;
                try {
                    $response = Http::timeout(3)
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'X-Repara-Webhook-Signature' => $signature,
                        ])
                        ->withBody($body, 'application/json')
                        ->post($endpoint->url);

                    $lastCode = $response->status();
                    if ($response->successful()) {
                        $status = 'delivered';
                        $delivered++;
                        break;
                    }
                } catch (Throwable) {
                    $lastCode = 0;
                }
            }

            DB::table('webhook_deliveries')->insert([
                'webhook_endpoint_id' => $endpoint->id,
                'event_name' => $eventName,
                'payload' => $body,
                'attempts' => $attempts,
                'status' => $status,
                'last_status_code' => $lastCode,
                'delivered_at' => $status === 'delivered' ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $delivered;
    }
}
