<?php

namespace App\Services;

class ImageService
{
    public function createThumbnail(
        string $sourcePath,
        string $miniDir,
        string $fileName
    ): void {

        if (!is_dir($miniDir)) {
            mkdir($miniDir, 0777, true);
        }

        $miniPath = $miniDir . "/" . $fileName;

        $this->resize($sourcePath, $miniPath);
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

        [$width, $height] = $info;
        $mime = $info['mime'];

        $scale = min($maxW / $width, $maxH / $height, 1);

        $newW = (int)($width * $scale);
        $newH = (int)($height * $scale);

        $dst = imagecreatetruecolor($newW, $newH);

        $src = null;

        switch ($mime) {
            case 'image/jpeg':
                $src = imagecreatefromjpeg($source);
                break;

            case 'image/png':
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $src = imagecreatefrompng($source);
                break;

            case 'image/webp':
                $src = imagecreatefromwebp($source);
                break;

            default:
                throw new \Exception("Unsupported image type: " . $mime);
        }

        imagecopyresampled(
            $dst,
            $src,
            0, 0, 0, 0,
            $newW,
            $newH,
            $width,
            $height
        );

        match ($mime) {
            'image/jpeg' => imagejpeg($dst, $target, 85),
            'image/png'  => imagepng($dst, $target),
            'image/webp' => imagewebp($dst, $target),
        };

        imagedestroy($dst);

        if ($src) {
            imagedestroy($src);
        }
    }
}