<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Ai\AiQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiQuotaController extends Controller
{
    public function update(Request $request, AiQuotaService $quotaService): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'daily_limit' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $quotaService->setDailyLimit(
            User::query()->findOrFail((int) $validated['user_id']),
            (int) $validated['daily_limit'],
            $request->user()
        );

        return back()->with('status', 'Kuota AI harian berhasil diperbarui.');
    }
}
