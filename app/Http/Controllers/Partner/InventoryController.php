<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\SparePart;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user->organization_id) {
            abort(403);
        }

        $parts = SparePart::query()
            ->where('organization_id', $user->organization_id)
            ->orderBy('name')
            ->paginate(12);

        return view('partner.inventory.index', [
            'parts' => $parts,
            'roleKey' => $user->hasPermission('orders.approve_high_estimate') ? 'mitra_pemilik' : 'mitra_teknisi',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'stock_qty' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        SparePart::query()->create([
            'organization_id' => $user->organization_id,
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'unit' => $validated['unit'],
            'stock_qty' => (int) $validated['stock_qty'],
            'min_stock' => (int) $validated['min_stock'],
            'unit_price' => (float) $validated['unit_price'],
        ]);

        return redirect()->route('partner.inventory.index')->with('status', 'Suku cadang baru ditambahkan.');
    }

    public function adjust(Request $request, SparePart $sparePart, StockService $stockService): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id || $sparePart->organization_id !== $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'qty_change' => ['required', 'integer', 'not_in:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $qtyChange = (int) $validated['qty_change'];

        try {
            $stockService->recordMovement(
                $sparePart->id,
                $qtyChange,
                $qtyChange > 0 ? 'in' : 'out',
                $user->id,
                notes: $validated['notes'] ?? 'Penyesuaian stok mitra'
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['qty_change' => $e->getMessage()]);
        }

        return back()->with('status', "Stok {$sparePart->name} diperbarui.");
    }
}
