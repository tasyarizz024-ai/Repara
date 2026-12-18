<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $devicesCount = Device::query()->where('user_id', $user->id)->count();
        $orders = ServiceRequest::query()
            ->where('customer_id', $user->id)
            ->with(['organization', 'device.deviceModel.brand'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $activeCount = ServiceRequest::query()
            ->where('customer_id', $user->id)
            ->whereNotIn('status', ['lunas_diserahkan', 'batal', 'ditolak_mitra', 'ditolak_pelanggan'])
            ->count();

        $waitingApprovalCount = ServiceRequest::query()
            ->where('customer_id', $user->id)
            ->where('status', 'menunggu_persetujuan_pelanggan')
            ->count();

        $latestOrder = $orders->first();
        $timeline = $latestOrder
            ? DB::table('v_service_timeline')
                ->where('service_request_id', $latestOrder->id)
                ->orderByDesc('changed_at')
                ->limit(5)
                ->get()
            : collect();

        return view('customer.dashboard', [
            'devicesCount' => $devicesCount,
            'activeCount' => $activeCount,
            'waitingApprovalCount' => $waitingApprovalCount,
            'orders' => $orders,
            'latestOrder' => $latestOrder,
            'timeline' => $timeline,
        ]);
    }
}
