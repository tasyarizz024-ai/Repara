<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AiGovernanceService
{
    public function __construct(
        private readonly AiGateway $gateway,
    ) {}

    public function recordClassificationFeedback(
        ?int $serviceRequestId,
        int $suggestedProblemTypeId,
        int $finalProblemTypeId,
        int $correctedBy,
        ?string $note = null
    ): int {
        return (int) DB::table('ai_feedback')->insertGetId([
            'service_request_id' => $serviceRequestId,
            'suggested_problem_type_id' => $suggestedProblemTypeId,
            'final_problem_type_id' => $finalProblemTypeId,
            'corrected_by' => $correctedBy,
            'is_accepted' => $suggestedProblemTypeId === $finalProblemTypeId,
            'note' => $note,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array{total: int, accepted: int, acceptance_rate: float}
     */
    public function acceptanceStats(): array
    {
        $total = DB::table('ai_feedback')->count();
        $accepted = DB::table('ai_feedback')->where('is_accepted', true)->count();

        return [
            'total' => $total,
            'accepted' => $accepted,
            'acceptance_rate' => $total > 0 ? round(($accepted / $total) * 100, 2) : 0.0,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function proposeRiskyAction(User $user, string $actionType, array $payload): int
    {
        return (int) DB::table('ai_pending_actions')->insertGetId([
            'user_id' => $user->id,
            'action_type' => $actionType,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function reviewPendingAction(int $actionId, User $reviewer, string $decision, string $reason): void
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Keputusan harus approved atau rejected.');
        }

        $row = DB::table('ai_pending_actions')->where('id', $actionId)->first();
        if (! $row || $row->status !== 'pending') {
            throw new InvalidArgumentException('Tindakan tertunda tidak ditemukan atau sudah diproses.');
        }

        DB::table('ai_pending_actions')->where('id', $actionId)->update([
            'status' => $decision,
            'reviewed_by' => $reviewer->id,
            'review_reason' => $reason,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array{prompt_version: string, total_cases: int, passed_cases: int, score_percent: float}
     */
    public function runEvaluation(string $promptVersion): array
    {
        $cases = DB::table('ai_eval_cases')->get();
        $total = $cases->count();
        $passed = 0;

        foreach ($cases as $case) {
            $res = $this->gateway->consult(null, (string) $case->question, 'eval');
            if ($res['ok'] && str_contains(mb_strtolower($res['reply']), mb_strtolower((string) $case->expected_keyword))) {
                $passed++;
            }
        }

        $score = $total > 0 ? round(($passed / $total) * 100, 2) : 0.0;

        DB::table('ai_eval_runs')->insert([
            'prompt_version' => $promptVersion,
            'total_cases' => $total,
            'passed_cases' => $passed,
            'score_percent' => $score,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'prompt_version' => $promptVersion,
            'total_cases' => $total,
            'passed_cases' => $passed,
            'score_percent' => $score,
        ];
    }
}
