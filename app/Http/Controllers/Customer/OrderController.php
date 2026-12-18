<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Device;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\ProblemType;
use App\Models\Service;
use App\Models\ServiceRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = ServiceRequest::query()
            ->where('customer_id', $request->user()->id)
            ->with(['organization', 'device.deviceModel.brand'])
            ->orderByDesc('id')
            ->paginate(12);

        return view('customer.orders.index', [
            'orders' => $orders,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $devices = Device::query()
            ->where('user_id', $user->id)
            ->with('deviceModel.brand')
            ->get();
        $organizations = Organization::query()
            ->where('verification_status', 'verified')
            ->orderBy('name')
            ->get();
        $problems = ProblemType::query()->orderBy('name')->get();
        $services = Service::query()->where('is_active', true)->with('organization')->get();

        return view('customer.orders.create', [
            'devices' => $devices,
            'organizations' => $organizations,
            'problems' => $problems,
            'services' => $services,
            'idempotencyKey' => Str::uuid()->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'problem_type_id' => ['nullable', 'integer', 'exists:problem_types,id'],
            'complaint' => ['required', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            DB::statement('CALL sp_ajukan_servis(?, ?, ?, ?, ?, ?, @req_id, @doc_no, @kode, @pesan)', [
                $request->user()->id,
                (int) $validated['organization_id'],
                (int) $validated['device_id'],
                ! empty($validated['problem_type_id']) ? (int) $validated['problem_type_id'] : null,
                $validated['complaint'],
                $validated['idempotency_key'] ?? Str::uuid()->toString(),
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['complaint' => $this->friendlyDbError($e->getMessage())]);
        }

        $out = DB::selectOne('SELECT @req_id AS req_id, @doc_no AS doc_no, @pesan AS pesan');

        return redirect()
            ->route('customer.orders.show', (int) $out->req_id)
            ->with('status', "{$out->pesan} Nomor: {$out->doc_no}");
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        if ($serviceRequest->customer_id !== $request->user()->id) {
            abort(403);
        }

        $serviceRequest->load(['organization', 'device.deviceModel.brand', 'items', 'problemType']);
        $estimate = DB::table('estimates')
            ->where('service_request_id', $serviceRequest->id)
            ->orderByDesc('id')
            ->first();
        $timeline = DB::table('v_service_timeline')
            ->where('service_request_id', $serviceRequest->id)
            ->orderByDesc('changed_at')
            ->get();
        $payments = Payment::query()
            ->where('service_request_id', $serviceRequest->id)
            ->orderByDesc('id')
            ->get();
        $comments = Comment::query()
            ->where('service_request_id', $serviceRequest->id)
            ->with('author')
            ->orderByDesc('id')
            ->get();

        return view('customer.orders.show', [
            'order' => $serviceRequest,
            'estimate' => $estimate,
            'timeline' => $timeline,
            'payments' => $payments,
            'comments' => $comments,
        ]);
    }

    public function approveEstimate(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        if ($serviceRequest->customer_id !== $request->user()->id) {
            abort(403);
        }

        $estimate = DB::table('estimates')
            ->where('service_request_id', $serviceRequest->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if (! $estimate) {
            return back()->withErrors(['order' => 'Tidak ada estimasi aktif yang menunggu persetujuan.']);
        }

        try {
            DB::statement('CALL sp_setujui_estimasi(?, ?, @kode, @pesan)', [
                $estimate->id,
                $request->user()->id,
            ]);
            DB::table('service_requests')->where('id', $serviceRequest->id)->update(['status' => 'menunggu_dp']);
            Payment::query()->create([
                'service_request_id' => $serviceRequest->id,
                'payment_type' => 'dp',
                'amount' => round(((float) $estimate->total_amount) * 0.30, 2),
                'status' => 'pending',
                'expires_at' => now()->addMinutes(30),
            ]);
        } catch (QueryException $e) {
            return back()->withErrors(['order' => $this->friendlyDbError($e->getMessage())]);
        }

        return back()->with('status', 'Estimasi disetujui. Silakan lakukan pembayaran DP 30% simulasi.');
    }

    public function paySimulated(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        if ($serviceRequest->customer_id !== $request->user()->id) {
            abort(403);
        }

        $payment = Payment::query()
            ->where('service_request_id', $serviceRequest->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if (! $payment) {
            $type = $serviceRequest->status === 'menunggu_pelunasan' ? 'final' : 'dp';
            $amount = $type === 'final'
                ? round(((float) $serviceRequest->total_amount) * 0.70, 2)
                : round(((float) $serviceRequest->total_amount) * 0.30, 2);

            $payment = Payment::query()->create([
                'service_request_id' => $serviceRequest->id,
                'payment_type' => $type,
                'amount' => $amount,
                'status' => 'pending',
            ]);
        }

        DB::statement('CALL sp_catat_pembayaran(?, ?, ?, @kode, @pesan)', [
            $payment->id,
            'paid',
            'SIM-WEB-'.Str::upper(Str::random(6)),
        ]);

        return back()->with('status', 'Pembayaran simulasi berhasil dicatat.');
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        if ($serviceRequest->customer_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::statement('CALL sp_batalkan_servis(?, ?, ?, @kode, @pesan)', [
                $serviceRequest->id,
                $request->user()->id,
                $validated['reason'] ?? 'Dibatalkan oleh pelanggan',
            ]);
        } catch (QueryException $e) {
            return back()->withErrors(['order' => $this->friendlyDbError($e->getMessage())]);
        }

        return back()->with('status', 'Pesanan berhasil dibatalkan dan stok yang ditahan telah dilepas.');
    }

    private function friendlyDbError(string $raw): string
    {
        if (str_contains($raw, ': ')) {
            $parts = explode(': ', $raw);

            return trim((string) end($parts));
        }

        return 'Terjadi kesalahan aturan basis data. Periksa masukan Anda.';
    }
}
