<?php

namespace App\Services\Gallery;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GalleryImageProcessor
{
    /**
     * Store an optimized WebP copy and a generated thumbnail when GD/WebP is available.
     * Falls back to the original upload on servers without the required GD functions.
     */
    public function store(UploadedFile $file): array
    {
        $fallbackPath = $file->store('gallery/media', 'local');
        $fallback = [
            'media_path' => $fallbackPath,
            'thumbnail_path' => null,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
        ];

        if (!function_exists('imagewebp')) return $fallback;

        $mime = $file->getMimeType();
        $source = match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($file->getRealPath()) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($file->getRealPath()) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
            default => false,
        };
        if (!$source) return $fallback;

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width < 1 || $height < 1 || ($width * $height) > 50000000) { imagedestroy($source); return $fallback; }

        $main = $this->resize($source, $width, $height, 1920, 1920);
        $thumb = $this->resize($source, $width, $height, 640, 480);
        imagedestroy($source);

        $token = (string) Str::uuid();
        $mainTemp = tempnam(sys_get_temp_dir(), 'simtaru-main-');
        $thumbTemp = tempnam(sys_get_temp_dir(), 'simtaru-thumb-');
        $mainPath = "gallery/media/{$token}.webp";
        $thumbPath = "gallery/thumbnails/{$token}.webp";

        try {
            $mainOk = imagewebp($main, $mainTemp, 82);
            $thumbOk = imagewebp($thumb, $thumbTemp, 78);
            imagedestroy($main);
            imagedestroy($thumb);

            if (!$mainOk || !$thumbOk) return $fallback;

            $mainStored = Storage::disk('local')->put($mainPath, file_get_contents($mainTemp));
            $thumbStored = Storage::disk('local')->put($thumbPath, file_get_contents($thumbTemp));
            if (!$mainStored || !$thumbStored) {
                Storage::disk('local')->delete([$mainPath, $thumbPath]);
                return $fallback;
            }
            Storage::disk('local')->delete($fallbackPath);

            return [
                'media_path' => $mainPath,
                'thumbnail_path' => $thumbPath,
                'mime_type' => 'image/webp',
                'file_size' => Storage::disk('local')->size($mainPath),
            ];
        } finally {
            if (is_file($mainTemp)) @unlink($mainTemp);
            if (is_file($thumbTemp)) @unlink($thumbTemp);
        }
    }

    private function resize($source, int $width, int $height, int $maxWidth, int $maxHeight)
    {
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        return $target;
    }
}
