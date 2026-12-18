<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    public function show(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        if ($serviceRequest->customer_id !== $request->user()->id && ! $request->user()->hasPermission('admin.view_audit')) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $serviceRequest->load('items');

        $serviceSubtotal = (float) $serviceRequest->items->where('item_type', 'service')->sum('subtotal');
        $partsSubtotal = (float) $serviceRequest->items->where('item_type', 'part')->sum('subtotal');

        return response()->json([
            'api_version' => 'v2',
            'data' => [
                'id' => $serviceRequest->id,
                'doc_no' => $serviceRequest->doc_no,
                'status' => $serviceRequest->status,
                'estimate_breakdown' => [
                    'service_amount' => number_format($serviceSubtotal, 2, '.', ''),
                    'parts_amount' => number_format($partsSubtotal, 2, '.', ''),
                    'total_amount' => $serviceRequest->total_amount,
                    'items' => $serviceRequest->items->map(fn ($item): array => [
                        'id' => $item->id,
                        'item_type' => $item->item_type,
                        'description' => $item->description,
                        'qty' => $item->qty,
                        'unit_price' => $item->unit_price,
                        'subtotal' => $item->subtotal,
                    ])->values(),
                ],
            ],
        ]);
    }
}
