<?php

namespace App\Shipping;

interface ShipmentGateway
{
    public function isConfigured(): bool;

    public function send(ShipmentRequestData $request): ShipmentResult;
}