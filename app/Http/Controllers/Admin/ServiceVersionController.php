<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterVersion;
use App\Models\Service;
use App\Services\MasterData\ServiceVersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceVersionController extends Controller
{
    public function index(Service $service): JsonResponse
    {
        $versions = MasterVersion::query()
            ->where('service_id', $service->id)
            ->orderByDesc('version_number')
            ->get();

        return response()->json(['data' => $versions]);
    }

    public function restore(
        Request $request,
        Service $service,
        MasterVersion $masterVersion,
        ServiceVersionService $versionService
    ): RedirectResponse {
        $versionService->restore($service, $masterVersion, $request->user());

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->id,
            'page' => '/admin/services/'.$service->id.'/versions',
            'action' => 'restore_service_version',
            'metadata' => json_encode(['service_id' => $service->id, 'version_id' => $masterVersion->id]),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Versi layanan berhasil dipulihkan.');
    }
}
