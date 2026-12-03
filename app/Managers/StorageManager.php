<?php

namespace App\Managers;

use App\Entities\StorageImages;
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

    public function updateProductsPricesAndQuantities(array $quantities, array $pricesEUR, array $pricesPLN): void
    {
        foreach ($quantities as $productId => $quantity) {
            $priceEUR = $pricesEUR[$productId] ?? null;
            $pricePLN = $pricesPLN[$productId] ?? null;

            $result = $this->storageRepository->updateProductPriceAndQuantity(
                (int)$productId,
                (int)$quantity,
                $priceEUR !== null ? (float)$priceEUR : null,
                $pricePLN !== null ? (float)$pricePLN : null);
        }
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

    public function getProduct(string $slug): ?array {
        $product = $this->storageRepository->getProductbySlug($slug);

        if (!$product) {
            return null;
        }

        $peonyId = $product['peonyId'];
        $images = $this->storageImagesRepository->getImagesByPeonyId($peonyId);

        return [
            'product' => $product,
            'images' => $images
        ];
    }

    public function addNewProduct(array $data, array $files): void {
        $this->db->begin_transaction();

        $productId = null;
        $images = [];
        $slug = null;

        try {
            $slug = $this->fileService->slugify($data['name']);
            $data['slug'] = $slug;

            $productId = $this->storageRepository->insertProduct($data);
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
        var_dump($data);
        try {
            $this->storageRepository->updateProduct($productId, $data);
            $this->storageImagesRepository->unSetMain($productId);

            if (!empty($_POST['main_image_id'])) {
                $this->storageImagesRepository->setMain(
                    (int)$_POST['main_image_id']
                );
            } else {
                $firstImage = $this->storageImagesRepository->getFirstImage($productId);

                if ($firstImage) {
                    $this->storageImagesRepository->setMain($firstImage['id']);
                }
            }

            if (!empty($deleteImages)) {

                foreach ($deleteImages as $imageId) {

                    $image = $this->storageImagesRepository->getImageById($imageId);

                    if ($image) {
                        $this->fileService->deleteProductFiles(
                            $slug,
                            [$image['filename']]
                        );

                        $this->storageImagesRepository->deleteOneImage($imageId);
                    }
                }
            };
            $this->storageImagesRepository->reorderPositions($productId);
            $newImages = $this->fileService->uploadGallery($files, $slug);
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

    public function deleteProduct(int $productId): void {
        $this->db->begin_transaction();

        try {
            $product = $this->storageRepository->getProductById($productId);

            if(!$product) {
                throw new \Exception(("Produkt nie istnieje!"));
            }

            $slug = $product['slug'];

            $this->storageRepository->deleteProdcutById($productId);

            $this->db->commit();

            $this->fileService->deleteProductFolder($slug);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}