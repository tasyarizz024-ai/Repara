<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityFeedController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = ActivityLog::query()->orderByDesc('created_at')->orderByDesc('id');
        if (! $user->hasPermission('admin.view_audit')) {
            $query->where('user_id', $user->id);
        }

        return response()->json($query->paginate(20));
    }
}
