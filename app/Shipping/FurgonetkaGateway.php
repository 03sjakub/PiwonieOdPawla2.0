<?php

namespace App\Shipping;

class FurgonetkaGateway implements ShipmentGateway
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(ShipmentRequestData $request): ShipmentResult
    {
        throw new ShipmentException('Połączenie z API Furgonetki nie jest jeszcze skonfigurowane.');
    }
}