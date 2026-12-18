<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PersonalDataExportController extends Controller
{
    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'page' => '/account/personal-data/export',
            'action' => 'export_personal_data',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $devices = Device::query()->where('user_id', $user->id)->get(['id', 'model_id', 'nickname', 'created_at']);
        $orders = ServiceRequest::query()->where('customer_id', $user->id)->get(['id', 'doc_no', 'status', 'total_amount', 'created_at']);

        return response()->json([
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
            ],
            'devices' => $devices,
            'service_requests' => $orders,
        ]);
    }
}
