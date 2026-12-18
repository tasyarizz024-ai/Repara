<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use App\Models\SparePart;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orgId = $request->user()->organization_id;
        if (! $orgId) {
            abort(403);
        }

        $orders = ServiceRequest::query()
            ->where('organization_id', $orgId)
            ->with(['customer', 'device.deviceModel.brand'])
            ->orderByDesc('id')
            ->paginate(12);

        return view('partner.orders.index', [
            'orders' => $orders,
            'roleKey' => $request->user()->hasPermission('orders.approve_high_estimate') ? 'mitra_pemilik' : 'mitra_teknisi',
        ]);
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        $user = $request->user();
        if (! $user->organization_id || $serviceRequest->organization_id !== $user->organization_id) {
            abort(403);
        }

        $serviceRequest->load(['customer', 'device.deviceModel.brand', 'items']);
        $services = Service::query()->where('organization_id', $user->organization_id)->where('is_active', true)->get();
        $parts = SparePart::query()->where('organization_id', $user->organization_id)->orderBy('name')->get();
        $estimate = DB::table('estimates')->where('service_request_id', $serviceRequest->id)->orderByDesc('id')->first();
        $timeline = DB::table('v_service_timeline')->where('service_request_id', $serviceRequest->id)->orderByDesc('changed_at')->get();

        return view('partner.orders.show', [
            'order' => $serviceRequest,
            'services' => $services,
            'parts' => $parts,
            'estimate' => $estimate,
            'timeline' => $timeline,
            'roleKey' => $user->hasPermission('orders.approve_high_estimate') ? 'mitra_pemilik' : 'mitra_teknisi',
        ]);
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id || $serviceRequest->organization_id !== $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:diterima,ditolak_mitra,diperiksa,selesai,menunggu_pelunasan'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $serviceRequest->status;

        try {
            DB::transaction(function () use ($serviceRequest, $user, $validated, $oldStatus): void {
                DB::table('service_requests')
                    ->where('id', $serviceRequest->id)
                    ->update(['status' => $validated['status'], 'updated_at' => now()]);

                DB::table('service_status_history')->insert([
                    'service_request_id' => $serviceRequest->id,
                    'changed_by' => $user->id,
                    'from_status' => $oldStatus,
                    'to_status' => $validated['status'],
                    'note' => $validated['note'] ?? 'Status diperbarui oleh mitra.',
                    'changed_at' => now(),
                ]);
            });
        } catch (QueryException $e) {
            return back()->withErrors(['status' => 'Perpindahan status tidak diizinkan oleh aturan alur.']);
        }

        return back()->with('status', "Status pesanan diubah menjadi {$validated['status']}.");
    }

    public function addItem(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id || $serviceRequest->organization_id !== $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'item_type' => ['required', 'in:service,part'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'spare_part_id' => ['nullable', 'integer', 'exists:spare_parts,id'],
            'description' => ['required', 'string', 'max:200'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $qty = (int) $validated['qty'];
        $price = (float) $validated['unit_price'];

        ServiceRequestItem::query()->create([
            'service_request_id' => $serviceRequest->id,
            'item_type' => $validated['item_type'],
            'service_id' => $validated['service_id'] ?? null,
            'spare_part_id' => $validated['spare_part_id'] ?? null,
            'description' => $validated['description'],
            'qty' => $qty,
            'unit_price' => $price,
            'subtotal' => round($qty * $price, 2),
        ]);

        return back()->with('status', 'Rincian biaya berhasil ditambahkan.');
    }

    public function createEstimate(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id || $serviceRequest->organization_id !== $user->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            DB::statement('CALL sp_buat_estimasi(?, ?, ?, @est_id, @kode, @pesan)', [
                $serviceRequest->id,
                $user->id,
                (float) ($validated['discount'] ?? 0),
            ]);
            $out = DB::selectOne('SELECT @pesan AS pesan');
        } catch (QueryException $e) {
            return back()->withErrors(['estimate' => 'Gagal membuat estimasi. Pastikan status diterima/diperiksa dan rincian sudah diisi.']);
        }

        return back()->with('status', $out->pesan ?? 'Estimasi berhasil dibuat.');
    }

    public function ownerApprove(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();
        if (! $user->organization_id || $serviceRequest->organization_id !== $user->organization_id) {
            abort(403);
        }

        $estimate = DB::table('estimates')
            ->where('service_request_id', $serviceRequest->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if (! $estimate) {
            return back()->withErrors(['estimate' => 'Estimasi tidak ditemukan.']);
        }

        try {
            DB::transaction(function () use ($estimate, $serviceRequest, $user): void {
                DB::table('estimates')
                    ->where('id', $estimate->id)
                    ->update(['approved_by' => $user->id, 'updated_at' => now()]);

                DB::table('service_requests')
                    ->where('id', $serviceRequest->id)
                    ->update(['status' => 'menunggu_persetujuan_pelanggan', 'updated_at' => now()]);

                DB::table('service_status_history')->insert([
                    'service_request_id' => $serviceRequest->id,
                    'changed_by' => $user->id,
                    'from_status' => 'menunggu_approval_pemilik',
                    'to_status' => 'menunggu_persetujuan_pelanggan',
                    'note' => 'Estimasi disetujui oleh pemilik mitra.',
                    'changed_at' => now(),
                ]);
            });
        } catch (QueryException $e) {
            return back()->withErrors(['estimate' => 'Pembuat estimasi tidak boleh menyetujui estimasi yang sama.']);
        }

        return back()->with('status', 'Estimasi disetujui pemilik dan diteruskan ke pelanggan.');
    }
}
