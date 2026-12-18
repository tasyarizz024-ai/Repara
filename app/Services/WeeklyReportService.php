<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class WeeklyReportService
{
    public function __construct(
        private readonly EmailOutboxService $outbox,
    ) {}

    public function queuePartnerWeeklyReports(): int
    {
        $owners = User::query()
            ->whereNotNull('organization_id')
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('name', 'mitra_pemilik'))
            ->get();

        $queued = 0;
        $since = now()->subDays(7);

        foreach ($owners as $owner) {
            $summary = DB::table('service_requests')
                ->where('organization_id', $owner->organization_id)
                ->where('created_at', '>=', $since)
                ->selectRaw('COUNT(*) AS total_orders, COALESCE(SUM(total_amount), 0) AS total_revenue')
                ->first();

            $body = "Ringkasan Mingguan Mitra:\n"
                ."Total Pesanan: {$summary->total_orders}\n"
                ."Total Nilai: Rp{$summary->total_revenue}";

            $this->outbox->queue($owner->email, 'Laporan Mingguan Mitra REPARA', $body);
            $queued++;
        }

        return $queued;
    }
}
