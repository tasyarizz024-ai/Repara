<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AiCallLog;
use App\Services\Ai\ContextualAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AiCallLog::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('customer.ai.index', [
            'logs' => $logs,
        ]);
    }

    public function store(Request $request, ContextualAiService $contextualAi): RedirectResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:1000'],
        ]);

        $result = $contextualAi->askWithUserContext($request->user(), $validated['prompt']);

        if (! $result['ok']) {
            return back()->withErrors(['prompt' => $result['reply']]);
        }

        return back()->with('status', 'Konsultasi AI dicatat.');
    }
}
