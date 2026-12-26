<?php

namespace App\Core;

use App\Repositories\StorageRepository;

class ShoppingCartManager
{
    private StorageRepository $storageRepository;

    public function __construct(StorageRepository $storageRepository) {
        $this->storageRepository = $storageRepository;
    }

    public function validateCart(array $cart, $translations, bool $forceOrder = false): array
    {
        $poprawionyKoszyk = [
            'items' => [],
            'totalPricePLN' => 0,
            'totalPriceEUR' => 0
        ];

        $komunikaty = [];

        $currency = ($_SESSION['user']['currency'] ?? 'PLN') === 'EUR' ? 'EUR' : 'PLN';
        $includeHidden = (int) ($_SESSION['user']['userStatus'] ?? 0) >= 2;

        foreach ($cart['items'] ?? [] as $produkt) {

            $id = (int)($produkt['peonyId'] ?? 0);
            $iloscZamawiana = (int)($produkt['quantity'] ?? 0);

            if ($id < 1 || $iloscZamawiana < 1) {
                continue;
            }

            $dane = $this->storageRepository->getCartProduct($id, $includeHidden);
            $nazwa = $dane?->getPeonyName() ?? (string) ($produkt['title'] ?? '');
            $iloscDostepna = $dane?->getQuantity() ?? 0;

            if (!$dane || $iloscDostepna < 1 || $dane->getPrice($currency) <= 0) {
                $komunikaty[] = [
                    'type' => 'error',
                    'product' => $nazwa,
                    'message' => 'unavailable'
                ];
                continue;
            }

            if ($iloscZamawiana > $iloscDostepna) {

                $komunikaty[] = [
                    'type' => 'warning',
                    'product' => $nazwa,
                    'message' => 'lessQuantity',
                    'ordered' => $iloscZamawiana,
                    'available' => $iloscDostepna
                ];

                $iloscZamawiana = $iloscDostepna;
            }

            $produkt = [
                'peonyId' => $id,
                'title' => $nazwa,
                'pricePLN' => $dane->getPeonyPricePLN(),
                'priceEUR' => $dane->getPeonyPriceEUR(),
                'quantity' => $iloscZamawiana,
                'availableStock' => $iloscDostepna,
                'imagePath' => $dane->getMainImage()
                    ? 'Public/img/thumbnails/' . $dane->getSlug() . '/' . $dane->getMainImage()
                    : '',
            ];

            $poprawionyKoszyk['items'][] = $produkt;

            $poprawionyKoszyk['totalPricePLN'] += $produkt['pricePLN'] * $produkt['quantity'];
            $poprawionyKoszyk['totalPriceEUR'] += $produkt['priceEUR'] * $produkt['quantity'];
        }

        return [
            'cart' => $poprawionyKoszyk,
            'messages' => $komunikaty
        ];
    }
}