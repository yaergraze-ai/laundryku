<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SecureUploadService
{
    private const ALLOWED_MIME = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function storeSafeImage(UploadedFile $file, string $folder): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Berkas gambar tidak valid.');
        }

        if ($file->getSize() > 3 * 1024 * 1024) {
            throw new RuntimeException('Ukuran berkas gambar maksimal 3 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($file->getRealPath());

        if (! in_array($detectedMime, self::ALLOWED_MIME, true)) {
            throw new RuntimeException('Format gambar wajib JPG, PNG, atau WebP asli.');
        }

        $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
        $filename = Str::uuid()->toString() . '.jpg';
        $relativePath = "private/{$safeFolder}/{$filename}";

        // Re-encode via GD to strip EXIF metadata & neutralize embedded payloads
        $imageResource = match ($detectedMime) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'image/png' => @imagecreatefrompng($file->getRealPath()),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
            default => false,
        };

        if (! $imageResource) {
            throw new RuntimeException('Gambar rusak atau tidak dapat diproses dengan aman.');
        }

        ob_start();
        imagejpeg($imageResource, null, 88);
        $cleanBinary = ob_get_clean();
        imagedestroy($imageResource);

        if (! $cleanBinary) {
            throw new RuntimeException('Gagal mengonversi gambar.');
        }

        Storage::disk('local')->put($relativePath, $cleanBinary);

        return "{$safeFolder}/{$filename}";
    }
}
