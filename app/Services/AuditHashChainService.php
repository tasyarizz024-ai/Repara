<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AuditHashChainService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function append(?int $actorId, string $action, string $tableName, ?int $rowId, ?array $oldValues, ?array $newValues): int
    {
        $last = DB::table('audit_logs')
            ->whereNotNull('row_hash')
            ->orderByDesc('id')
            ->first(['row_hash']);

        $prevHash = $last?->row_hash ?? str_repeat('0', 64);
        $createdAt = now()->format('Y-m-d H:i:s');
        $oldJson = $oldValues !== null ? json_encode($oldValues, JSON_THROW_ON_ERROR) : null;
        $newJson = $newValues !== null ? json_encode($newValues, JSON_THROW_ON_ERROR) : null;

        $rowHash = $this->computeHash($prevHash, $actorId, $action, $tableName, $rowId, $oldJson, $newJson, $createdAt);

        return (int) DB::table('audit_logs')->insertGetId([
            'actor_id' => $actorId,
            'action' => $action,
            'table_name' => $tableName,
            'row_id' => $rowId,
            'old_values' => $oldJson,
            'new_values' => $newJson,
            'prev_hash' => $prevHash,
            'row_hash' => $rowHash,
            'created_at' => $createdAt,
        ]);
    }

    /**
     * @return array{valid: bool, checked: int, broken_id: int|null}
     */
    public function verifyChain(): array
    {
        $rows = DB::table('audit_logs')
            ->whereNotNull('row_hash')
            ->orderBy('id')
            ->get();

        $expectedPrev = str_repeat('0', 64);
        $checked = 0;

        foreach ($rows as $row) {
            $checked++;
            $expectedHash = $this->computeHash(
                $expectedPrev,
                $row->actor_id !== null ? (int) $row->actor_id : null,
                (string) $row->action,
                (string) $row->table_name,
                $row->row_id !== null ? (int) $row->row_id : null,
                $row->old_values,
                $row->new_values,
                (string) $row->created_at
            );

            if ($row->prev_hash !== $expectedPrev || ! hash_equals($expectedHash, (string) $row->row_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_id' => (int) $row->id,
                ];
            }

            $expectedPrev = (string) $row->row_hash;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'broken_id' => null,
        ];
    }

    private function computeHash(
        string $prevHash,
        ?int $actorId,
        string $action,
        string $tableName,
        ?int $rowId,
        ?string $oldJson,
        ?string $newJson,
        string $createdAt
    ): string {
        $payload = implode('|', [
            $prevHash,
            (string) ($actorId ?? ''),
            $action,
            $tableName,
            (string) ($rowId ?? ''),
            $oldJson ?? '',
            $newJson ?? '',
            $createdAt,
        ]);

        return hash('sha256', $payload);
    }
}
