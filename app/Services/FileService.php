<?php

namespace App\Services;

use finfo;

class FileService
{
    private const PAGE_IMAGE_PREFIX = 'upload';

    public function __construct(
        private ImageService $imageService
    ) {}

    public function uploadGallery(array $files, string $slug): array
    {
        if (!self::isSafeSlug($slug)) {
            throw new \InvalidArgumentException('Unsafe product folder name.');
        }

        self::checkUploads($files);

        $uploadDir = "Public/img/photos/" . $slug;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $images = [];

        try {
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

            if (!empty($files['galleryImages']['tmp_name'][0])) {

                foreach ($files['galleryImages']['tmp_name'] as $i => $tmp) {
                    if ($tmp === '') {
                        continue;
                    }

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
            $this->deleteProductFiles($slug, array_column($images, 'filename'));
            throw $e;
        }

        return $images;
    }


    private static function checkUploads(array $files): void
    {
        foreach (['mainImage', 'galleryImages'] as $field) {
            foreach ((array) ($files[$field]['error'] ?? []) as $error) {
                if ($error !== UPLOAD_ERR_OK && $error !== UPLOAD_ERR_NO_FILE) {
                    throw new \RuntimeException('Nie udało się wysłać zdjęcia. Plik może być za duży.');
                }
            }
        }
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

    public function storePageImage(array $file, string $dir, int $maxSize): string
    {
        return $dir . "/" . $this->storeImage($file, $dir, null, self::PAGE_IMAGE_PREFIX, $maxSize);
    }

    public function deletePageImage(string $path): void
    {
        if (preg_match('~\APublic/img/(slider|home)/' . self::PAGE_IMAGE_PREFIX . '_[0-9a-f]{24}\.(jpg|png|webp)\z~', $path) === 1) {
            $this->safeDelete($path);
        }
    }

    private function storeImage(array $file, string $dir, ?string $prefix = null, ?string $slug = null, int $maxSize = ImageService::MAX_PHOTO_SIZE): string
    {
        $this->validateImage($file['tmp_name']);

        $extension = $this->getExtensionFromMime($file['tmp_name']);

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
            $this->imageService->limitSize($path, $maxSize);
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
            throw new \RuntimeException('Zdjęcie musi być w formacie JPG, PNG lub WebP.');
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
        return preg_match('/\A[a-z0-9_]+\z/', $slug) === 1;
    }

    public function deleteProductFolder(string $slug): void
    {
        if (!self::isSafeSlug($slug)) {
            throw new \InvalidArgumentException('Unsafe product folder name.');
        }

        foreach (["Public/img/photos/" . $slug, "Public/img/thumbnails/" . $slug] as $dir) {
            if (is_dir($dir) && count(array_diff(scandir($dir) ?: [], ['.', '..'])) === 0) {
                @rmdir($dir);
            }
        }
    }
}