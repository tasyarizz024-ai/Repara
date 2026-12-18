<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function serviceRequests(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $query = DB::table('v_service_request_report')
            ->whereBetween('created_at', [
                Carbon::parse($filters['from'])->startOfDay(),
                Carbon::parse($filters['to'])->endOfDay(),
            ]);

        $this->scopeByUser($query, $request);

        return response()->json($query->orderByDesc('created_at')->paginate(25));
    }

    public function dashboard(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = $filters['month'] ?? now()->format('Y-m');
        $recaps = DB::table('v_service_request_recaps')->where('report_month', $month);
        $rankings = DB::table('v_service_request_rankings')->where('report_month', $month);

        $this->scopeByUser($recaps, $request);
        $this->scopeByUser($rankings, $request);

        return response()->json([
            'month' => $month,
            'recaps' => $recaps->orderBy('status')->get(),
            'rankings' => $rankings->orderByDesc('total_requests')->orderBy('organization_name')->get(),
        ]);
    }

    private function scopeByUser($query, Request $request): void
    {
        $user = $request->user();
        if ($user->hasPermission('admin.view_audit')) {
            return;
        }

        if ($user->organization_id !== null) {
            $query->where('organization_id', $user->organization_id);

            return;
        }

        $query->where('customer_id', $user->id);
    }
}
