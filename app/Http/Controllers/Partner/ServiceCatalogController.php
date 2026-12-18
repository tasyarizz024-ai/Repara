<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\ProblemType;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user->organization_id) {
            abort(403);
        }

        $services = Service::query()
            ->where('organization_id', $user->organization_id)
            ->with('problemType')
            ->orderBy('name')
            ->paginate(12);

        $problems = ProblemType::query()->orderBy('name')->get();

        return view('partner.services.index', [
            'services' => $services,
            'problems' => $problems,
            'roleKey' => 'mitra_pemilik',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'problem_type_id' => ['required', 'integer', 'exists:problem_types,id'],
            'name' => ['required', 'string', 'max:150'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'estimated_duration_hours' => ['required', 'integer', 'min:1'],
        ]);

        Service::query()->create([
            'organization_id' => $user->organization_id,
            'problem_type_id' => (int) $validated['problem_type_id'],
            'name' => $validated['name'],
            'base_price' => (float) $validated['base_price'],
            'estimated_duration_hours' => (int) $validated['estimated_duration_hours'],
            'is_active' => true,
        ]);

        return redirect()->route('partner.services.index')->with('status', 'Layanan baru berhasil ditambahkan.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id || $service->organization_id !== $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'base_price' => ['required', 'numeric', 'min:0'],
        ]);

        $service->update(['base_price' => (float) $validated['base_price']]);

        return back()->with('status', "Harga layanan {$service->name} diperbarui.");
    }
}
