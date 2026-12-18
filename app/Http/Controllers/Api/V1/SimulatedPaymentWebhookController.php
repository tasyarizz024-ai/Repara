<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SimulatedPaymentWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = (string) config('app.key');
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('X-Repara-Signature', '');
        $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Tanda tangan webhook tidak sah.'], 401);
        }

        $validated = $request->validate([
            'event_id' => ['required', 'string', 'max:100'],
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'status' => ['required', 'in:paid,failed,expired'],
            'provider_ref' => ['nullable', 'string', 'max:120'],
        ]);

        $existing = PaymentWebhook::query()->where('event_id', $validated['event_id'])->first();
        if ($existing) {
            return response()->json(['ok' => true, 'idempotent' => true]);
        }

        DB::transaction(function () use ($validated): void {
            DB::statement('CALL sp_catat_pembayaran(?, ?, ?, @p_kode, @p_pesan)', [
                (int) $validated['payment_id'],
                $validated['status'],
                $validated['provider_ref'] ?? null,
            ]);

            PaymentWebhook::query()->create([
                'event_id' => $validated['event_id'],
                'payment_id' => (int) $validated['payment_id'],
                'status' => $validated['status'],
                'payload' => $validated,
                'processed_at' => now(),
            ]);
        });

        return response()->json(['ok' => true, 'idempotent' => false]);
    }
}
