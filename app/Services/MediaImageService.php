<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaImageService
{
    private const MAX_BYTES = 2097152; // 2 MB

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Validate MIME, file size, and dimensions server-side, strip EXIF via GD re-encode,
     * and store as WebP with a random filename.
     */
    public function storeSingle(
        UploadedFile $file,
        string $directory = 'branding',
        int $minWidth = 32,
        int $minHeight = 32,
        int $maxDimension = 1200,
        ?string $previousPath = null
    ): string {
        [$source, $srcW, $srcH] = $this->validateAndLoad($file, $minWidth, $minHeight);

        $dstW = $srcW;
        $dstH = $srcH;
        if ($srcW > $maxDimension || $srcH > $maxDimension) {
            $ratio = min($maxDimension / max(1, $srcW), $maxDimension / max(1, $srcH));
            $dstW = max(1, (int) round($srcW * $ratio));
            $dstH = max(1, (int) round($srcH * $ratio));
        }

        $path = trim($directory, '/').'/'.Str::random(32).'.webp';
        $this->encodeWebpToDisk($source, $srcW, $srcH, $dstW, $dstH, $path);
        imagedestroy($source);

        $this->deletePaths([$previousPath]);

        return $path;
    }

    /**
     * Generate 800w, 1600w, and 2400w WebP variants for responsive srcset delivery.
     *
     * @param  list<string|null>  $previousPaths
     * @return array{variants: array{800: string, 1600: string, 2400: string}, default: string}
     */
    public function storeResponsiveVariants(
        UploadedFile $file,
        string $directory = 'pages',
        int $minWidth = 320,
        int $minHeight = 180,
        array $previousPaths = []
    ): array {
        [$source, $srcW, $srcH] = $this->validateAndLoad($file, $minWidth, $minHeight);

        $baseId = Str::random(28);
        $dir = trim($directory, '/');
        $variants = [];

        foreach ([800, 1600, 2400] as $targetW) {
            $dstW = $targetW;
            $dstH = max(1, (int) round($srcH * ($targetW / max(1, $srcW))));
            $variantPath = "{$dir}/{$baseId}-{$targetW}w.webp";
            $this->encodeWebpToDisk($source, $srcW, $srcH, $dstW, $dstH, $variantPath);
            $variants[$targetW] = $variantPath;
        }

        imagedestroy($source);
        $this->deletePaths($previousPaths);

        return [
            'variants' => $variants,
            'default' => $variants[1600],
        ];
    }

    /**
     * @param  list<string|null>  $paths
     */
    public function deletePaths(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    /**
     * @return array{0: \GdImage, 1: int, 2: int}
     */
    private function validateAndLoad(UploadedFile $file, int $minWidth, int $minHeight): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new InvalidArgumentException('Uploaded image could not be read.');
        }

        if (($file->getSize() ?? 0) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Image must be 2 MB or smaller.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($realPath);
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Only JPEG, PNG, or WebP images are allowed.');
        }

        $dims = @getimagesize($realPath);
        if ($dims === false || ($dims[0] ?? 0) < $minWidth || ($dims[1] ?? 0) < $minHeight) {
            throw new InvalidArgumentException("Image dimensions must be at least {$minWidth}x{$minHeight} pixels.");
        }
        if (($dims[0] ?? 0) > 8000 || ($dims[1] ?? 0) > 8000) {
            throw new InvalidArgumentException('Image dimensions cannot exceed 8000x8000 pixels.');
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if ($source === false) {
            throw new InvalidArgumentException('Image file could not be decoded.');
        }

        return [$source, (int) $dims[0], (int) $dims[1]];
    }

    private function encodeWebpToDisk(\GdImage $source, int $srcW, int $srcH, int $dstW, int $dstH, string $path): void
    {
        $canvas = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        ob_start();
        imagewebp($canvas, null, 82);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);

        Storage::disk('public')->put($path, $bytes);
    }
}
