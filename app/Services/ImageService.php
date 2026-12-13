<?php

namespace App\Services;

class ImageService
{
    public const MAX_PHOTO_SIZE = 1600;
    public const MAX_PIXELS = 50000000;

    public function createThumbnail(
        string $sourcePath,
        string $miniDir,
        string $fileName
    ): void {

        if (!is_dir($miniDir)) {
            mkdir($miniDir, 0755, true);
        }

        $miniPath = $miniDir . "/" . $fileName;

        $this->resize($sourcePath, $miniPath);
    }

    public function limitSize(string $path, int $maxSize = self::MAX_PHOTO_SIZE): void
    {
        $info = getimagesize($path);

        if ($info === false) {
            throw new \Exception("Invalid image file");
        }

        if (max($info[0], $info[1]) > $maxSize || $this->readOrientation($path, $info['mime']) > 1) {
            $this->resize($path, $path, $maxSize, $maxSize);
        }
    }

    public function resize(
        string $source,
        string $target,
        int $maxW = 600,
        int $maxH = 600
    ): void {

        $info = getimagesize($source);

        if ($info === false) {
            throw new \Exception("Invalid image file");
        }

        if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new \Exception("Zdjęcie ma zbyt dużą rozdzielczość");
        }

        $mime = $info['mime'];

        $src = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($source),
            'image/png'  => imagecreatefrompng($source),
            'image/webp' => imagecreatefromwebp($source),
            default      => throw new \Exception("Unsupported image type: " . $mime),
        };

        $src = $this->applyOrientation($src, $this->readOrientation($source, $mime));

        $width = imagesx($src);
        $height = imagesy($src);

        $scale = min($maxW / $width, $maxH / $height, 1);

        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));

        $dst = imagecreatetruecolor($newW, $newH);

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        match ($mime) {
            'image/jpeg' => imagejpeg($dst, $target, 85),
            'image/png'  => imagepng($dst, $target, 6),
            'image/webp' => imagewebp($dst, $target, 85),
        };
    }

    private function readOrientation(string $path, string $mime): int
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return (int) ($exif['Orientation'] ?? 1);
    }

    private function applyOrientation(\GdImage $image, int $orientation): \GdImage
    {
        return match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }
}