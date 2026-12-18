<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermissionChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermissionChangeRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'action' => ['required', 'in:grant,revoke'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        PermissionChangeRequest::query()->create([
            'target_user_id' => (int) $validated['target_user_id'],
            'role_id' => (int) $validated['role_id'],
            'action' => $validated['action'],
            'requested_by' => $request->user()->id,
            'status' => 'pending',
            'reason' => $validated['reason'],
        ]);

        return back()->with('status', 'Permintaan perubahan hak akses diajukan dan menunggu persetujuan admin kedua.');
    }

    public function review(Request $request, PermissionChangeRequest $permissionChangeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($permissionChangeRequest->requested_by === $request->user()->id) {
            return back()->withErrors(['decision' => 'Pengaju perubahan hak akses tidak boleh menyetujui permintaannya sendiri.']);
        }

        if ($permissionChangeRequest->status !== 'pending') {
            return back()->withErrors(['decision' => 'Permintaan ini sudah diproses sebelumnya.']);
        }

        DB::transaction(function () use ($permissionChangeRequest, $request, $validated): void {
            $permissionChangeRequest->forceFill([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'review_note' => $validated['review_note'] ?? null,
                'reviewed_at' => now(),
            ])->save();

            if ($validated['decision'] === 'approved') {
                $targetUser = $permissionChangeRequest->targetUser;
                if ($permissionChangeRequest->action === 'grant') {
                    $targetUser->roles()->syncWithoutDetaching([
                        $permissionChangeRequest->role_id => ['assigned_by' => $request->user()->id],
                    ]);
                } else {
                    $targetUser->roles()->detach($permissionChangeRequest->role_id);
                }
            }
        });

        return back()->with('status', 'Keputusan perubahan hak akses telah dicatat.');
    }
}
