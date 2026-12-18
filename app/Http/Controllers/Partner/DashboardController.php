<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\SparePart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $orgId = $user->organization_id;

        if (! $orgId) {
            abort(403, 'Akun mitra harus terhubung ke organisasi.');
        }

        $orders = ServiceRequest::query()
            ->where('organization_id', $orgId)
            ->with(['customer', 'device.deviceModel.brand'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $lowStockParts = SparePart::query()
            ->where('organization_id', $orgId)
            ->whereColumn('stock_qty', '<=', 'min_stock')
            ->orderBy('stock_qty')
            ->get();

        $pendingOwnerApprovals = DB::table('estimates as e')
            ->join('service_requests as sr', 'sr.id', '=', 'e.service_request_id')
            ->where('sr.organization_id', $orgId)
            ->where('sr.status', 'menunggu_approval_pemilik')
            ->where('e.status', 'pending')
            ->select('e.*', 'sr.doc_no')
            ->get();

        return view('partner.dashboard', [
            'organization' => $user->organization,
            'orders' => $orders,
            'lowStockParts' => $lowStockParts,
            'pendingOwnerApprovals' => $pendingOwnerApprovals,
            'roleKey' => $user->hasPermission('orders.approve_high_estimate') ? 'mitra_pemilik' : 'mitra_teknisi',
        ]);
    }
}
