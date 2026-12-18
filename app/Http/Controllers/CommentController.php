<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $user = $request->user();
        if (! $this->canAccessOrder($user, $serviceRequest)) {
            abort(403);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'mentioned_user_ids' => ['nullable', 'array'],
            'mentioned_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $mentionedIds = $validated['mentioned_user_ids'] ?? [];
        foreach ($mentionedIds as $targetId) {
            $targetUser = User::query()->findOrFail((int) $targetId);
            if (! $this->canAccessOrder($targetUser, $serviceRequest)) {
                return response()->json([
                    'message' => 'Pengguna yang disebut tidak berhak mengakses dokumen ini.',
                ], 422);
            }
        }

        $comment = Comment::query()->create([
            'service_request_id' => $serviceRequest->id,
            'user_id' => $user->id,
            'body' => $validated['body'],
            'mentioned_user_ids' => $mentionedIds,
        ]);

        return response()->json(['data' => $comment], 201);
    }

    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        if ($comment->user_id !== $request->user()->id && ! $request->user()->hasPermission('admin.view_audit')) {
            abort(403);
        }

        $comment->delete();

        return response()->json(['ok' => true]);
    }

    private function canAccessOrder(User $user, ServiceRequest $order): bool
    {
        if ($user->hasPermission('admin.view_audit')) {
            return true;
        }

        if ($order->customer_id === $user->id) {
            return true;
        }

        return $user->organization_id !== null && $user->organization_id === $order->organization_id;
    }
}
