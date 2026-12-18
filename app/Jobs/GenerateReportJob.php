<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\BackgroundJobRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class GenerateReportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $runId,
        public readonly bool $simulateFailure = false,
    ) {}

    public function handle(): void
    {
        $run = BackgroundJobRun::query()->findOrFail($this->runId);
        $run->forceFill([
            'status' => 'processing',
            'attempts' => $run->attempts + 1,
        ])->save();

        if ($this->simulateFailure) {
            throw new \RuntimeException('Simulasi kegagalan pekerjaan laporan latar.');
        }

        $totalOrders = DB::table('service_requests')->count();

        $run->forceFill([
            'status' => 'completed',
            'result_summary' => "Ringkasan selesai untuk {$totalOrders} pesanan.",
            'finished_at' => now(),
        ])->save();
    }

    public function failed(Throwable $exception): void
    {
        BackgroundJobRun::query()->where('id', $this->runId)->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'finished_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
