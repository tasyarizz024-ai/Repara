<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class SystemStatusController extends Controller
{
    public function show(): JsonResponse
    {
        try {
            $connection = (string) config('database.health_connection', config('database.default'));
            DB::connection($connection)->selectOne('SELECT 1 AS ok');
            $dbStatus = 'ok';
            $httpCode = 200;
        } catch (Throwable) {
            $dbStatus = 'down';
            $httpCode = 503;
        }

        return response()->json([
            'status' => $dbStatus === 'ok' ? 'healthy' : 'degraded',
            'database' => $dbStatus,
            'queue_driver' => config('queue.default'),
            'session_driver' => config('session.driver'),
            'checked_at' => now()->toIso8601String(),
        ], $httpCode);
    }
}
