<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\ServiceRequest;
use App\Services\ServiceRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $requests = ServiceRequest::query()
            ->where('customer_id', $request->user()->id)
            ->with('items')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json($requests);
    }

    public function store(Request $request, ServiceRequestService $service): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'problem_type_id' => ['nullable', 'integer', 'exists:problem_types,id'],
            'complaint' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:service,part'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $device = Device::query()->findOrFail((int) $validated['device_id']);
        if ($device->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Perangkat bukan milik Anda.'], 403);
        }

        $created = $service->createWithItems(
            $request->user()->id,
            (int) $validated['organization_id'],
            $device->id,
            $validated['problem_type_id'] ?? null,
            $validated['complaint'],
            $validated['items'],
            $request->header('Idempotency-Key')
        );

        return response()->json(['data' => $created], 201);
    }

    public function show(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        if ($serviceRequest->customer_id !== $request->user()->id && ! $request->user()->hasPermission('admin.view_audit')) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $serviceRequest->load('items')]);
    }
}
