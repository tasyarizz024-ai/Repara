<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $organizations = Organization::query()->orderBy('name')->get();
        $users = User::query()->with('roles')->orderByDesc('id')->limit(15)->get();
        $alerts = DB::table('security_alerts')->whereNull('resolved_at')->orderByDesc('id')->limit(10)->get();

        return view('admin.dashboard', [
            'pendingOrgsCount' => $organizations->where('verification_status', 'pending')->count(),
            'totalOrdersCount' => ServiceRequest::query()->count(),
            'alertsCount' => $alerts->count(),
            'organizations' => $organizations,
            'users' => $users,
            'alerts' => $alerts,
        ]);
    }

    public function verifyOrganization(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:verified,rejected,suspended'],
        ]);

        $organization->update([
            'verification_status' => $validated['verification_status'],
            'verified_at' => $validated['verification_status'] === 'verified' ? now() : null,
        ]);

        return back()->with('status', "Status mitra {$organization->name} diubah menjadi {$validated['verification_status']}.");
    }
}
