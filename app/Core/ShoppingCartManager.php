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

        foreach ($cart['items'] as $produkt) {

            $id = (int)$produkt['peonyId'];
            $nazwa = $produkt['title'];
            $iloscZamawiana = (int)$produkt['quantity'];

            $iloscDostepna = $this->storageRepository->peonyStockById($id);

            $produkt['availableStock'] = $iloscDostepna;

            if ($iloscDostepna == 0) {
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

                $produkt['quantity'] = $iloscDostepna;
            }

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