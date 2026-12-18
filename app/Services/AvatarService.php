<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AvatarService
{
    private const MAX_BYTES = 2097152; // 2 MB

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function store(UploadedFile $file, ?string $previousPath = null): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new InvalidArgumentException('Uploaded image could not be read.');
        }

        if (($file->getSize() ?? 0) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Avatar must be 2 MB or smaller.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($realPath);

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Only JPEG, PNG, or WebP images are allowed.');
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if ($source === false) {
            throw new InvalidArgumentException('Invalid image file.');
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $maxDim = 512;
        $dstW = $srcW;
        $dstH = $srcH;

        if ($srcW > $maxDim || $srcH > $maxDim) {
            $ratio = min($maxDim / max(1, $srcW), $maxDim / max(1, $srcH));
            $dstW = max(1, (int) round($srcW * $ratio));
            $dstH = max(1, (int) round($srcH * $ratio));
        }

        // Re-encoding to a fresh canvas strips all EXIF and embedded metadata.
        $canvas = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        ob_start();
        imagewebp($canvas, null, 82);
        $webpBytes = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        $path = 'avatars/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, $webpBytes);

        if ($previousPath !== null && $previousPath !== '' && Storage::disk('public')->exists($previousPath)) {
            Storage::disk('public')->delete($previousPath);
        }

        return $path;
    }
}
