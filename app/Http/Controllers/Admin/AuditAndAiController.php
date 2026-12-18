<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCallLog;
use App\Models\AuditLog;
use App\Services\AuditHashChainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditAndAiController extends Controller
{
    public function auditIndex(): View
    {
        $logs = AuditLog::query()->with('actor')->orderByDesc('id')->paginate(15);
        $alerts = DB::table('security_alerts')->orderByDesc('id')->limit(10)->get();

        return view('admin.audit.index', [
            'logs' => $logs,
            'alerts' => $alerts,
            'chainResult' => session('chain_result'),
        ]);
    }

    public function runChainVerification(AuditHashChainService $chain): RedirectResponse
    {
        $result = $chain->verifyChain();

        return redirect()
            ->route('admin.audit.page')
            ->with('chain_result', $result)
            ->with('status', $result['valid'] ? 'Rantai hash audit utuh.' : "Rantai hash terputus pada baris #{$result['broken_id']}.");
    }

    public function aiIndex(): View
    {
        $logs = AiCallLog::query()->with('user')->orderByDesc('id')->paginate(15);
        $evalRuns = DB::table('ai_eval_runs')->orderByDesc('id')->limit(10)->get();

        return view('admin.ai.index', [
            'logs' => $logs,
            'evalRuns' => $evalRuns,
        ]);
    }
}
