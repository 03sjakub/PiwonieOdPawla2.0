<?php

namespace App\Services;

use App\Services\ImageService;
use finfo;

class FileService
{
    public function __construct(
        private ImageService $imageService
    ) {}

    public function uploadGallery(array $files, string $slug): array
    {
        if (!self::isSafeSlug($slug)) {
            throw new \InvalidArgumentException('Unsafe product folder name.');
        }

        $uploadDir = "Public/img/photos/" . $slug;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $images = [];

        try {
            // MAIN IMAGE
            if (isset($files['mainImage']) && is_uploaded_file($files['mainImage']['tmp_name'])) {

                $mainFile = $this->storeImage(
                    $files['mainImage'],
                    $uploadDir,
                    "_main",
                    $slug
                );

                $images[] = [
                    'filename' => $mainFile,
                ];

                $this->imageService->createThumbnail(
                    $uploadDir . "/" . $mainFile,
                    "Public/img/thumbnails/" . $slug,
                    $mainFile
                );
            }

            // GALLERY IMAGES
            if (!empty($files['galleryImages']['tmp_name'][0])) {

                foreach ($files['galleryImages']['tmp_name'] as $i => $tmp) {

                    $fileData = [
                        'tmp_name' => $tmp,
                        'name' => $files['galleryImages']['name'][$i]
                    ];

                    $fileName = $this->storeImage(
                        $fileData,
                        $uploadDir,
                        null,
                        $slug
                    );

                    $images[] = [
                        'filename' => $fileName,
                    ];

                    $this->imageService->createThumbnail(
                        $uploadDir . "/" . $fileName,
                        "Public/img/thumbnails/" . $slug,
                        $fileName
                    );
                }
            }
        } catch (\Throwable $e) {
            // Do not leave the files of a half-finished upload behind.
            $this->deleteProductFiles($slug, array_column($images, 'filename'));
            throw $e;
        }

        return $images;
    }


    public function deleteProductFiles(string $productName, array $files): void
    {
        $slug = $this->slugify($productName);

        if (!self::isSafeSlug($slug)) {
            throw new \InvalidArgumentException('Unsafe product folder name.');
        }

        $dir = "Public/img/photos/" . $slug;
        $mini = "Public/img/thumbnails/" . $slug;

        foreach ($files as $file) {
            $file = basename((string) $file);
            $this->safeDelete($dir . "/" . $file);
            $this->safeDelete($mini . "/" . $file);
        }
    }

    private function storeImage(array $file, string $dir, ?string $prefix = null, ?string $slug = null): string
    {
        $this->validateImage($file['tmp_name']);

        $extension = $this->getExtensionFromMime($file['tmp_name']);

        // Random, not time-based: a hidden product's photo address cannot be guessed.
        $unique = bin2hex(random_bytes(12));

        $base = $slug ? $slug . "_" : "";

        $fileName = $prefix
            ? $base . $prefix . "_" . $unique . "." . $extension
            : $base . $unique . "." . $extension;

        $path = $dir . "/" . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $path)) {
            throw new \Exception("Upload failed");
        }

        try {
            $this->imageService->limitSize($path);
        } catch (\Throwable $e) {
            $this->safeDelete($path);
            throw $e;
        }

        return $fileName;
    }

    private function validateImage(string $tmpPath): void
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);

        $allowed = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!in_array($mime, $allowed, true)) {
            throw new \Exception("Invalid file type: " . $mime);
        }
    }

    private function getExtensionFromMime(string $tmpPath): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);

        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default => throw new \Exception("Unsupported mime type")
        };
    }

    private function safeDelete(string $path): void
    {
        if (file_exists($path)) {
            unlink($path);
        }
    }

    public function slugify(string $text): string
    {
        if (class_exists(\Transliterator::class)) {
            $converted = \Transliterator::create('Any-Latin; Latin-ASCII; Lower()')?->transliterate($text);
            $text = is_string($converted) ? $converted : $text;
        }

        $text = strtr(mb_strtolower($text, 'UTF-8'), [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n',
            'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
        ]);
        $text = preg_replace('/[^a-z0-9]+/', '_', $text);
        $text = trim($text, '_');

        return $text !== '' ? $text : 'produkt';
    }

    public static function isSafeSlug(string $slug): bool
    {
        return preg_match('/^[a-z0-9_]+$/', $slug) === 1;
    }

    public function deleteProductFolder(string $slug): void
    {
        if (!self::isSafeSlug($slug)) {
            throw new \InvalidArgumentException('Unsafe product folder name.');
        }

        $this->deleteDirectory("Public/img/photos/" . $slug);
        $this->deleteDirectory("Public/img/thumbnails/" . $slug);
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);

        foreach ($files as $file) {
            $path = $dir . '/' . $file;

            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}