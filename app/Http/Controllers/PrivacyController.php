<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Models\PrivacyConsent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PrivacyController extends Controller
{
    public function recordConsent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'policy_version' => ['required', 'string', 'max:30'],
        ]);

        PrivacyConsent::query()->create([
            'user_id' => $request->user()->id,
            'policy_version' => $validated['policy_version'],
            'ip_address' => $request->ip(),
            'consented_at' => now(),
        ]);

        return back()->with('status', 'Persetujuan kebijakan privasi berhasil dicatat.');
    }

    public function requestDeletion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        DataDeletionRequest::query()->create([
            'user_id' => $request->user()->id,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
            'due_at' => now()->addDays(14),
        ]);

        return back()->with('status', 'Permintaan penghapusan data dicatat dengan batas waktu 14 hari.');
    }
}
