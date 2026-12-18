<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceRequestPrintController extends Controller
{
    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        $user = $request->user();
        $isOwner = $serviceRequest->customer_id === $user->id;
        $isPartner = $user->organization_id !== null && $user->organization_id === $serviceRequest->organization_id;
        $isAdmin = $user->hasPermission('admin.view_audit');

        if (! $isOwner && ! $isPartner && ! $isAdmin) {
            abort(403);
        }

        $serviceRequest->load(['customer', 'organization', 'device.deviceModel.brand', 'items']);

        return view('service-requests.print', [
            'order' => $serviceRequest,
        ]);
    }
}
