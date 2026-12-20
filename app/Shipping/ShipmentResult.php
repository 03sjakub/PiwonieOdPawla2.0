<?php

namespace App\Shipping;

final class ShipmentResult
{
    public function __construct(
        public readonly string $packageId,
        public readonly ?string $trackingNumber,
        public readonly ?string $labelPdf,
    ) {
    }
}