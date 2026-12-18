<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ApiKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function index(Request $request): View
    {
        $keys = ApiKey::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return view('account.api-keys', [
            'keys' => $keys,
            'newPlainKey' => session('new_api_key'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $plainKey = 'rpr_'.Str::random(40);

        ApiKey::query()->create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => substr($plainKey, 0, 12),
        ]);

        return redirect()
            ->route('account.api-keys.index')
            ->with('status', 'Kunci API baru dibuat. Salin sekarang karena hanya ditampilkan sekali.')
            ->with('new_api_key', $plainKey);
    }

    public function destroy(Request $request, ApiKey $apiKey): RedirectResponse
    {
        if ($apiKey->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($apiKey->revoked_at === null) {
            $apiKey->forceFill(['revoked_at' => now()])->save();
        }

        return redirect()
            ->route('account.api-keys.index')
            ->with('status', "Kunci API {$apiKey->name} berhasil dicabut.");
    }
}
