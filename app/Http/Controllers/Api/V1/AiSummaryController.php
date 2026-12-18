<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiSummary;
use App\Models\ServiceRequest;
use App\Services\Ai\AiGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use JsonException;

class AiSummaryController extends Controller
{
    /** @throws JsonException */
    public function store(Request $request, ServiceRequest $serviceRequest, AiGateway $gateway): JsonResponse
    {
        abort_unless($serviceRequest->isVisibleTo($request->user()), 403);
        $serviceRequest->load('items');
        $source = [
            'doc_no' => $serviceRequest->doc_no,
            'status' => $serviceRequest->status,
            'complaint' => $serviceRequest->complaint,
            'total_amount' => (string) $serviceRequest->total_amount,
            'updated_at' => $serviceRequest->updated_at?->toISOString(),
            'items' => $serviceRequest->items->map(static fn ($item): array => [
                'description' => $item->description,
                'qty' => $item->qty,
                'unit_price' => (string) $item->unit_price,
                'subtotal' => (string) $item->subtotal,
                'updated_at' => $item->updated_at?->toISOString(),
            ])->all(),
        ];
        $prompt = json_encode($source, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $sourceHash = hash('sha256', $prompt);
        $cached = AiSummary::query()
            ->where('service_request_id', $serviceRequest->id)
            ->where('source_hash', $sourceHash)
            ->first();

        if ($cached) {
            return response()->json(['data' => $cached, 'cached' => true]);
        }

        $result = $gateway->consult($request->user(), $prompt, 'document_summary');
        if (! $result['ok']) {
            $status = $result['log']->status === 'quota_exceeded' ? 429 : 503;

            return response()->json(['message' => $result['reply']], $status);
        }

        $summary = AiSummary::query()->create([
            'service_request_id' => $serviceRequest->id,
            'source_hash' => $sourceHash,
            'summary' => (string) ($result['log']->response_text ?? $result['reply']),
        ]);

        return response()->json(['data' => $summary, 'cached' => false], 201);
    }

    public function feedback(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        abort_unless($serviceRequest->isVisibleTo($request->user()), 403);
        $validated = $request->validate([
            'summary_id' => ['required', 'integer', 'exists:ai_summaries,id'],
            'is_accurate' => ['required', 'boolean'],
        ]);
        $summary = AiSummary::query()
            ->where('service_request_id', $serviceRequest->id)
            ->findOrFail((int) $validated['summary_id']);

        $summary->forceFill([
            'is_accurate' => (bool) $validated['is_accurate'],
            'feedback_by' => $request->user()->id,
            'feedback_at' => now(),
        ])->save();

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->id,
            'page' => '/api/v1/service-requests/'.$serviceRequest->id.'/summary-feedback',
            'action' => 'rate_ai_summary',
            'metadata' => json_encode(['summary_id' => $summary->id, 'is_accurate' => (bool) $validated['is_accurate']]),
            'created_at' => now(),
        ]);

        return response()->json(['data' => $summary->fresh()]);
    }
}
