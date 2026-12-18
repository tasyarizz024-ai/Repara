<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttachmentVersionService
{
    private const MAX_QUOTA_BYTES = 52_428_800; // 50 MB

    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function uploadVersion(User $user, UploadedFile $file, string $attachableType, int $attachableId, ?Attachment $existing = null): Attachment
    {
        $usedBytes = (int) Attachment::query()->where('user_id', $user->id)->sum('size_bytes');
        if (($usedBytes + (int) $file->getSize()) > self::MAX_QUOTA_BYTES) {
            throw new InvalidArgumentException('Kuota penyimpanan 50 MB per pelanggan telah terlampaui.');
        }

        $stored = $this->attachmentService->storeImage($user, $file, $attachableType, $attachableId);

        $parent = $existing ?? $stored;
        $nextVersion = ((int) DB::table('attachment_versions')->where('attachment_id', $parent->id)->max('version_number')) + 1;

        DB::table('attachment_versions')->where('attachment_id', $parent->id)->update(['is_current' => false]);
        DB::table('attachment_versions')->insert([
            'attachment_id' => $parent->id,
            'version_number' => $nextVersion,
            'path' => $stored->path,
            'mime_type' => $stored->mime_type,
            'size_bytes' => $stored->size_bytes,
            'is_current' => true,
            'created_at' => now(),
        ]);

        if ($existing) {
            $existing->forceFill([
                'path' => $stored->path,
                'mime_type' => $stored->mime_type,
                'size_bytes' => $stored->size_bytes,
            ])->save();
            $stored->delete();

            return $existing->fresh();
        }

        return $parent;
    }

    public function restoreVersion(Attachment $attachment, int $versionNumber): Attachment
    {
        $ver = DB::table('attachment_versions')
            ->where('attachment_id', $attachment->id)
            ->where('version_number', $versionNumber)
            ->first();

        if (! $ver) {
            throw new InvalidArgumentException('Versi berkas tidak ditemukan.');
        }

        DB::table('attachment_versions')->where('attachment_id', $attachment->id)->update(['is_current' => false]);
        DB::table('attachment_versions')->where('id', $ver->id)->update(['is_current' => true]);

        $attachment->forceFill([
            'path' => $ver->path,
            'mime_type' => $ver->mime_type,
            'size_bytes' => $ver->size_bytes,
        ])->save();

        return $attachment->fresh();
    }
}
