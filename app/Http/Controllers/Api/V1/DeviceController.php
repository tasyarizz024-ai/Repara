<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $devices = Device::query()
            ->where('user_id', $request->user()->id)
            ->with(['deviceModel.brand', 'deviceModel.category'])
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json($devices);
    }
}
