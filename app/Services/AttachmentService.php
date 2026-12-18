<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AttachmentService
{
    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public function storeImage(User $user, UploadedFile $file, string $attachableType, int $attachableId): Attachment
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! array_key_exists($ext, self::ALLOWED_MIMES)) {
            throw new InvalidArgumentException('Ekstensi berkas tidak diizinkan. Gunakan JPG, PNG, atau WEBP.');
        }

        $detectedMime = (string) $file->getMimeType();
        if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Tipe MIME berkas tidak valid.');
        }

        $realPath = $file->getRealPath();
        if (! $realPath || @getimagesize($realPath) === false) {
            throw new InvalidArgumentException('Berkas bukan gambar yang sah.');
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran berkas melebihi batas 5 MB.');
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $storedPath = $file->storeAs('attachments/'.now()->format('Y/m'), $filename, 'local');

        return Attachment::query()->create([
            'user_id' => $user->id,
            'attachable_type' => $attachableType,
            'attachable_id' => $attachableId,
            'disk' => 'local',
            'path' => (string) $storedPath,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'mime_type' => $detectedMime,
            'size_bytes' => (int) $file->getSize(),
            'created_at' => now(),
        ]);
    }

    public function deleteFile(Attachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }
}
