<?php

namespace App\Shipping;

final class ShipmentRequestData
{
    public function __construct(
        public readonly string $reference,
        public readonly string $carrier,
        public readonly string $size,
        public readonly string $receiverName,
        public readonly string $receiverEmail,
        public readonly string $receiverPhone,
        public readonly string $parcelPointCode,
    ) {
    }
}