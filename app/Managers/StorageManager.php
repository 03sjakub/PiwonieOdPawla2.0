<?php

namespace App\Managers;

use App\Entities\Storage;
use App\Entities\StorageImages;
use App\Helpers\Price;
use App\Repositories\StorageImagesRepository;
use App\Repositories\StorageRepository;
use App\Services\FileService;
use App\Services\ImageService;

class StorageManager
{
    private \mysqli $db;
    private StorageRepository $storageRepository;
    private FileService $fileService;
    private StorageImagesRepository $storageImagesRepository;

    public function __construct(StorageRepository $storageRepository, FileService $fileService, StorageImagesRepository $storageImagesRepository, private ImageService $imageService)
    {
        $this->storageRepository = $storageRepository;
        $this->storageImagesRepository = $storageImagesRepository;
        $this->fileService = $fileService;
        $this->db = $storageRepository->getConnection();
    }

    public function getAllPeonies(): array
    {
        return $this->storageRepository->getAllPeonies();
    }

    public function updateVisibility(int $peonyId, int $visibility): void
    {
        $this->storageRepository->updateVisibility($peonyId, $visibility);
    }

    public function updateProductsPricesAndQuantities(array $quantities, array $pricesEUR, array $pricesPLN, array $originalQuantities): bool
    {
        $allSaved = true;

        foreach ($originalQuantities as $productId => $original) {
            $quantity = filter_var($quantities[$productId] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $priceEUR = Price::parse($pricesEUR[$productId] ?? null);
            $pricePLN = Price::parse($pricesPLN[$productId] ?? null);

            if ($quantity === false || $priceEUR === null || $pricePLN === null) {
                $allSaved = false;
                continue;
            }

            $this->storageRepository->updatePrices((int) $productId, $priceEUR, $pricePLN);
            $this->storageRepository->changeQuantity((int) $productId, $quantity - (int) $original);
        }

        return $allSaved;
    }

    public function getProductWithImages(int $id): array {
        $product = $this->storageRepository->getProductById($id);
        $images = $this->storageImagesRepository->getImagesByPeonyId($id);

        return [
            'product' => $product,
            'images' => $images];
    }

    public function getProductWithFilters(array $filters, int $userStatus, string $currency): array {
        return $this->storageRepository->search($filters, $userStatus, $currency);
    }

    public function getProduct(string $slug, int $userStatus = 0): ?array {
        $product = $this->storageRepository->getProductBySlug($slug, $userStatus >= 2);

        if (!$product) {
            return null;
        }

        $images = $this->storageImagesRepository->getImagesByPeonyId($product->getPeonyId());

        return [
            'product' => $product,
            'images' => $images,
            'previous' => $this->storageRepository->getNeighbour($product, false, $userStatus >= 2),
            'next' => $this->storageRepository->getNeighbour($product, true, $userStatus >= 2)
        ];
    }

    private static function productFromForm(array $data): Storage {
        return new Storage([
            'peonyName' => (string) $data['name'],
            'peonyPricePLN' => (float) $data['pricePLN'],
            'peonyPriceEUR' => (float) $data['priceEUR'],
            'peonyHeight' => (string) $data['height'],
            'peonyVariant' => (string) $data['peonyVariant'],
            'quantity' => (int) $data['quantity'],
            'slug' => (string) ($data['slug'] ?? ''),
            'descriptionPL' => (string) $data['descriptionPL'],
            'descriptionEN' => (string) $data['descriptionEN'],
            'color' => (string) $data['color'],
            'visibility' => (bool) ($data['visibility'] ?? false),
        ]);
    }

    public function addNewProduct(array $data, array $files): void {
        $this->db->begin_transaction();

        $productId = null;
        $images = [];
        $slug = null;

        try {
            $slug = $this->uniqueSlug($this->fileService->slugify($data['name']));
            $data['slug'] = $slug;

            $productId = $this->storageRepository->insertProduct(self::productFromForm($data));
            $images = $this->fileService->uploadGallery($files, $slug);

            foreach ($images as $index => $img) {

                $this->storageImagesRepository->insertImage(
                    $productId,
                    $img['filename'],
                    $index,
                    $index === 0 ? 1 : 0
                );
            }

            $this->db->commit();

        } catch (\Throwable $e) {

            $this->db->rollback();

            if (!empty($images) && $slug) {
                $this->fileService->deleteProductFiles(
                    $slug,
                    array_column($images, 'filename')
                );
            }

            throw $e;
        }
    }

    public function updateProduct(
        int $productId,
        array $data,
        array $files,
        array $deleteImages,
        string $slug
    ): void {
        $this->db->begin_transaction();

        $images = [];
        $filesToDelete = [];

        try {
            $product = self::productFromForm($data);
            $product->setPeonyId($productId);
            $this->storageRepository->updateProduct($product);
            $this->storageRepository->changeQuantity($productId, (int) $data['quantity'] - (int) $data['originalQuantity']);

            $filesToDelete = [];

            foreach ($deleteImages as $imageId) {
                $image = $this->storageImagesRepository->getImageById((int) $imageId, $productId);

                if ($image) {
                    $filesToDelete[] = $image->getFilename();
                    $this->storageImagesRepository->deleteOneImage((int) $imageId, $productId);
                }
            }

            $this->storageImagesRepository->reorderPositions($productId);
            $newImages = $this->fileService->uploadGallery($files, $slug);
            $images = $newImages;
            $position = $this->storageImagesRepository->getMaxPosition($productId) + 1;

            foreach ($newImages as $img) {
                $this->storageImagesRepository->insertImage(
                    $productId,
                    $img['filename'],
                    $position,
                    0
                );

                $position++;
            }

            $mainImage = $this->storageImagesRepository->getImageById((int) ($_POST['main_image_id'] ?? 0), $productId)
                ?? $this->storageImagesRepository->getFirstImage($productId);

            if ($mainImage) {
                $this->storageImagesRepository->unSetMain($productId);
                $this->storageImagesRepository->setMain($mainImage->getId(), $productId);
            }

            $this->db->commit();

        } catch (\Throwable $e) {

            $this->db->rollback();

            if (!empty($images) && $slug) {
                $this->fileService->deleteProductFiles(
                    $slug,
                    array_column($images, 'filename')
                );
            }

            throw $e;
        }

        if ($filesToDelete) {
            try {
                $this->fileService->deleteProductFiles($slug, $filesToDelete);
            } catch (\Throwable $e) {
                error_log('Product ' . $productId . ': removing old photo files failed: ' . $e->getMessage());
            }
        }
    }

    private function uniqueSlug(string $base): string {
        $base = rtrim(substr($base, 0, 60), '_') ?: 'produkt';
        $slug = $base;
        $suffix = 2;

        while ($this->storageRepository->slugExists($slug)) {
            $slug = $base . '_' . $suffix++;
        }

        return $slug;
    }

    public function deleteProduct(int $productId): void {
        $this->db->begin_transaction();

        try {
            $product = $this->storageRepository->getProductById($productId);

            if(!$product) {
                throw new \Exception(("Produkt nie istnieje!"));
            }

            $slug = $product->getSlug();
            $images = $this->storageImagesRepository->getImagesByPeonyId($productId);

            $this->storageRepository->deleteProdcutById($productId);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        if (FileService::isSafeSlug($slug)) {
            try {
                $this->fileService->deleteProductFiles($slug, array_map(fn (StorageImages $image) => $image->getFilename(), $images));
                $this->fileService->deleteProductFolder($slug);
            } catch (\Throwable $e) {
                error_log('Product ' . $productId . ': removing photo files failed: ' . $e->getMessage());
            }
        }
    }
}