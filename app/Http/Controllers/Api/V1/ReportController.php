<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function periodComparison(Request $request): JsonResponse
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        $currentStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $currentEnd = $currentStart->copy()->endOfMonth();
        $prevStart = $currentStart->copy()->subMonth()->startOfMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();

        $currentQuery = DB::table('v_service_request_report')->whereBetween('created_at', [$currentStart, $currentEnd]);
        $prevQuery = DB::table('v_service_request_report')->whereBetween('created_at', [$prevStart, $prevEnd]);

        $this->scopeByUser($currentQuery, $request);
        $this->scopeByUser($prevQuery, $request);

        $currentTotal = (float) $currentQuery->sum('total_amount');
        $previousTotal = (float) $prevQuery->sum('total_amount');
        $diff = round($currentTotal - $previousTotal, 2);
        $pctChange = $previousTotal > 0.0
            ? round(($diff / $previousTotal) * 100, 2)
            : null;

        return response()->json([
            'current_month' => $currentStart->format('Y-m'),
            'previous_month' => $prevStart->format('Y-m'),
            'current_total' => $currentTotal,
            'previous_total' => $previousTotal,
            'difference' => $diff,
            'percentage_change' => $pctChange,
        ]);
    }

    public function windowTrends(Request $request): JsonResponse
    {
        $user = $request->user();
        $whereSql = '';
        $bindings = [];

        if (! $user->hasPermission('admin.view_audit')) {
            if ($user->organization_id !== null) {
                $whereSql = 'WHERE organization_id = ?';
                $bindings[] = $user->organization_id;
            } else {
                $whereSql = 'WHERE customer_id = ?';
                $bindings[] = $user->id;
            }
        }

        $rows = DB::select(
            "SELECT
                report_month,
                monthly_total,
                SUM(monthly_total) OVER (ORDER BY report_month) AS running_total,
                RANK() OVER (ORDER BY monthly_total DESC) AS revenue_rank
            FROM (
                SELECT DATE_FORMAT(created_at, '%Y-%m') AS report_month, SUM(total_amount) AS monthly_total
                FROM service_requests
                {$whereSql}
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ) AS monthly_agg
            ORDER BY report_month ASC",
            $bindings
        );

        return response()->json(['data' => $rows]);
    }

    public function exportCsv(Request $request): StreamedResponse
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
        $rows = $query->orderBy('created_at')->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['doc_no', 'organization_name', 'customer_name', 'status', 'total_amount', 'created_at']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->doc_no,
                    $row->organization_name,
                    $row->customer_name,
                    $row->status,
                    $row->total_amount,
                    $row->created_at,
                ]);
            }
            fclose($out);
        }, 'laporan-servis.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function crosstab(Request $request): JsonResponse
    {
        $rows = DB::table('service_requests as sr')
            ->leftJoin('problem_types as pt', 'pt.id', '=', 'sr.problem_type_id')
            ->selectRaw("COALESCE(pt.name, 'Umum') AS problem_name, DATE_FORMAT(sr.created_at, '%Y-%m') AS report_month, COUNT(*) AS total")
            ->groupByRaw("COALESCE(pt.name, 'Umum'), DATE_FORMAT(sr.created_at, '%Y-%m')")
            ->orderBy('problem_name')
            ->orderBy('report_month')
            ->get();

        $matrix = [];
        $months = [];
        foreach ($rows as $row) {
            $months[$row->report_month] = true;
            $matrix[$row->problem_name][$row->report_month] = (int) $row->total;
        }

        return response()->json([
            'months' => array_keys($months),
            'matrix' => $matrix,
        ]);
    }

    public function dynamicFilter(Request $request): JsonResponse
    {
        $allowedSort = ['created_at', 'total_amount', 'doc_no', 'status'];

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'max:40'],
            'sort_by' => ['nullable', 'in:'.implode(',', $allowedSort)],
            'sort_dir' => ['nullable', 'in:asc,desc'],
        ]);

        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDir = $validated['sort_dir'] ?? 'desc';

        $query = DB::table('v_service_request_report');
        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $this->scopeByUser($query, $request);

        return response()->json($query->orderBy($sortBy, $sortDir)->paginate(25));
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
