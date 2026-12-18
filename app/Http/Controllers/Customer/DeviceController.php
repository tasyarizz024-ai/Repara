<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $devices = Device::query()
            ->where('user_id', $request->user()->id)
            ->with(['deviceModel.brand', 'deviceModel.category'])
            ->orderByDesc('id')
            ->paginate(10);

        $models = DeviceModel::query()
            ->with(['brand', 'category'])
            ->orderBy('name')
            ->get();

        return view('customer.devices.index', [
            'devices' => $devices,
            'models' => $models,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'model_id' => ['required', 'integer', 'exists:device_models,id'],
            'nickname' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'imei' => ['nullable', 'digits:15'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $imei = $validated['imei'] ?? null;

        Device::query()->create([
            'user_id' => $request->user()->id,
            'model_id' => (int) $validated['model_id'],
            'nickname' => $validated['nickname'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'imei_encrypted' => $imei,
            'imei_hash' => $imei ? hash('sha256', $imei) : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('customer.devices.index')->with('status', 'Perangkat berhasil ditambahkan.');
    }

    public function destroy(Request $request, Device $device): RedirectResponse
    {
        if ($device->user_id !== $request->user()->id) {
            abort(403);
        }

        $device->delete();

        return redirect()->route('customer.devices.index')->with('status', 'Perangkat berhasil dihapus.');
    }
}
