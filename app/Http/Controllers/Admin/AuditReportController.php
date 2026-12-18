<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditHashChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'actor_id' => ['nullable', 'integer'],
            'table_name' => ['nullable', 'string', 'max:80'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = AuditLog::query()->orderByDesc('id');

        if (! empty($filters['actor_id'])) {
            $query->where('actor_id', (int) $filters['actor_id']);
        }
        if (! empty($filters['table_name'])) {
            $query->where('table_name', $filters['table_name']);
        }
        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', $filters['from'].' 00:00:00');
        }
        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', $filters['to'].' 23:59:59');
        }

        return response()->json($query->paginate(25));
    }

    public function verifyChain(AuditHashChainService $chain): JsonResponse
    {
        return response()->json($chain->verifyChain());
    }
}
