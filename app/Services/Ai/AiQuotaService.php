<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AiQuotaService
{
    public function consume(User $user): bool
    {
        $quotaDate = now()->toDateString();

        return DB::transaction(function () use ($user, $quotaDate): bool {
            $this->ensureQuotaRow($user->id, $quotaDate);

            $quota = DB::table('ai_user_quotas')
                ->where('user_id', $user->id)
                ->where('quota_date', $quotaDate)
                ->lockForUpdate()
                ->first();

            if ((int) $quota->used_count >= (int) $quota->daily_limit) {
                return false;
            }

            DB::table('ai_user_quotas')
                ->where('id', $quota->id)
                ->update([
                    'used_count' => (int) $quota->used_count + 1,
                    'updated_at' => now(),
                ]);

            return true;
        });
    }

    public function setDailyLimit(User $target, int $dailyLimit, User $actor): void
    {
        $quotaDate = now()->toDateString();

        DB::transaction(function () use ($target, $dailyLimit, $actor, $quotaDate): void {
            $this->ensureQuotaRow($target->id, $quotaDate);

            DB::table('ai_user_quotas')
                ->where('user_id', $target->id)
                ->where('quota_date', $quotaDate)
                ->lockForUpdate()
                ->first();

            DB::table('ai_user_quotas')
                ->where('user_id', $target->id)
                ->where('quota_date', $quotaDate)
                ->update([
                    'daily_limit' => $dailyLimit,
                    'updated_at' => now(),
                ]);

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'page' => '/admin/ai/quotas',
                'action' => 'update_ai_daily_quota',
                'metadata' => [
                    'target_user_id' => $target->id,
                    'daily_limit' => $dailyLimit,
                    'quota_date' => $quotaDate,
                ],
                'created_at' => now(),
            ]);
        });
    }

    private function ensureQuotaRow(int $userId, string $quotaDate): void
    {
        DB::table('ai_user_quotas')->insertOrIgnore([
            'user_id' => $userId,
            'quota_date' => $quotaDate,
            'daily_limit' => (int) config('ai.daily_quota', 20),
            'used_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
