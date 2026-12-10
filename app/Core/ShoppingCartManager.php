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

        $includeHidden = (int) ($_SESSION['user']['userStatus'] ?? 0) >= 2;

        foreach ($cart['items'] ?? [] as $produkt) {

            $id = (int)($produkt['peonyId'] ?? 0);
            $iloscZamawiana = (int)($produkt['quantity'] ?? 0);

            if ($id < 1 || $iloscZamawiana < 1) {
                continue;
            }

            $dane = $this->storageRepository->getCartProduct($id, $includeHidden);
            $nazwa = $dane['peonyName'] ?? ($produkt['title'] ?? '');
            $iloscDostepna = (int)($dane['quantity'] ?? 0);

            if (!$dane || $iloscDostepna < 1) {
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
                'pricePLN' => (float)$dane['peonyPricePLN'],
                'priceEUR' => (float)$dane['peonyPriceEUR'],
                'quantity' => $iloscZamawiana,
                'availableStock' => $iloscDostepna,
                'imagePath' => $dane['filename']
                    ? 'Public/img/thumbnails/' . $dane['slug'] . '/' . $dane['filename']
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