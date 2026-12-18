<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(Request $request, AttachmentService $service): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'attachable_type' => ['required', 'string', 'max:80'],
            'attachable_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->storeImage(
                $request->user(),
                $request->file('file'),
                $validated['attachable_type'],
                (int) $validated['attachable_id']
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('status', 'Berkas berhasil diunggah dengan aman.');
    }

    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        $user = $request->user();
        if ($attachment->user_id !== $user->id && ! $user->hasPermission('admin.view_audit')) {
            abort(403);
        }

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name);
    }
}
