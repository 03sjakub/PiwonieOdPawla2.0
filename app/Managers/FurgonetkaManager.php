<?php

namespace App\Managers;

use App\Entities\Order;
use App\Entities\OrderingCustomer;
use VeryCodeCom\FurgonetkaApi\Auth\Store\FileTokenStore;
use VeryCodeCom\FurgonetkaApi\Dto\Package;
use VeryCodeCom\FurgonetkaApi\Dto\Parcel;
use VeryCodeCom\FurgonetkaApi\Dto\Pickup;
use VeryCodeCom\FurgonetkaApi\Dto\Receiver;
use VeryCodeCom\FurgonetkaApi\Dto\ShipmentRequest;
use VeryCodeCom\FurgonetkaApi\Enum\AgreementOwner;
use VeryCodeCom\FurgonetkaApi\Enum\Carrier;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiConflictException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiHttpException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiLabelNotReadyException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiReauthorizationRequiredException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiValidationException;
use VeryCodeCom\FurgonetkaApi\FurgonetkaApiClient;
use VeryCodeCom\FurgonetkaApi\FurgonetkaApiConfig;

class FurgonetkaManager
{
    public const PARCEL_DIMENSIONS = [
        'A' => [38, 64, 8],
        'B' => [38, 64, 19],
        'C' => [38, 64, 41],
    ];

    private const SENDER_ENV = [
        'FURGONETKA_SENDER_NAME',
        'FURGONETKA_SENDER_STREET',
        'FURGONETKA_SENDER_POSTCODE',
        'FURGONETKA_SENDER_CITY',
        'FURGONETKA_SENDER_EMAIL',
        'FURGONETKA_SENDER_PHONE',
    ];

    private ?FurgonetkaApiClient $client = null;

    public static function tokenFile(): string
    {
        return env('FURGONETKA_TOKEN_FILE', dirname(__DIR__, 2) . '/storage/keys/furgonetka.json');
    }

    public static function isConnected(): bool
    {
        return is_file(self::tokenFile());
    }

    public static function createClient(): FurgonetkaApiClient
    {
        $directory = dirname(self::tokenFile());

        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        return FurgonetkaApiClient::create(FurgonetkaApiConfig::fromEnv(), new FileTokenStore(self::tokenFile()));
    }

    public function isConfigured(): bool
    {
        if (!class_exists(FurgonetkaApiClient::class) || !env('FURGONETKA_CLIENT_ID') || !env('FURGONETKA_CLIENT_SECRET')) {
            return false;
        }

        foreach (self::SENDER_ENV as $name) {
            if (!env($name)) {
                return false;
            }
        }

        return self::isConnected();
    }

    public function send(Order $order, OrderingCustomer $customer, string $size, ?string $previousPackageId): array
    {
        $packageId = null;

        try {
            $client = $this->client ??= self::createClient();
            $package = $previousPackageId !== null ? $this->reusablePackage($client, $previousPackageId) : null;

            if ($package === null) {
                $package = $client->createPackage($this->buildRequest($client, $order, $customer, $size));
                $packageId = $package->id;

                $result = $client->orderPackages([$package]);

                if (!$result->isSuccessful()) {
                    $errors = $result->errorsFor((string) $package->id) ?: $result->generalErrors() ?: $result->errors;

                    return $this->failure($packageId, $errors ? implode('; ', array_map('strval', $errors)) : 'Furgonetka nie przyjęła zamówienia przesyłki.');
                }
            }

            $packageId = $package->id;

            return [
                'packageId' => $packageId,
                'trackingNumber' => $client->fetchPackage($package)->waybillNumbers()[0] ?? null,
                'label' => $this->fetchLabel($client, $package),
                'error' => null,
            ];
        } catch (FurgonetkaApiConflictException) {
            return $this->failure($packageId, 'Regulamin InPost nie jest zaakceptowany. Zaakceptuj go w panelu Furgonetki i ponów wysyłkę.');
        } catch (FurgonetkaApiReauthorizationRequiredException) {
            return $this->failure($packageId, 'Sesja Furgonetki wygasła. Kliknij „Połącz z Furgonetką” nad listą zamówień.');
        } catch (FurgonetkaApiValidationException $e) {
            return $this->failure($packageId, implode('; ', $e->errors));
        } catch (FurgonetkaApiHttpException $e) {
            return $this->failure($packageId, $e->errors ? implode('; ', array_map('strval', $e->errors)) : $e->getMessage());
        } catch (FurgonetkaApiException|\RuntimeException $e) {
            return $this->failure($packageId, $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Furgonetka: ' . $e->getMessage());

            return $this->failure($packageId, 'Nieoczekiwany błąd połączenia z Furgonetką.');
        }
    }

    public function buildRequest(FurgonetkaApiClient $client, Order $order, OrderingCustomer $customer, string $size): ShipmentRequest
    {
        $services = $client->listServices();
        $service = $services->first(Carrier::InPost, AgreementOwner::Furgonetka) ?? $services->first(Carrier::InPost);

        if ($service === null || $service->id === null) {
            throw new \RuntimeException('Konto Furgonetki nie ma usługi InPost Paczkomaty.');
        }

        [$width, $depth, $height] = self::PARCEL_DIMENSIONS[$size] ?? self::PARCEL_DIMENSIONS['B'];

        return new ShipmentRequest(
            serviceId: $service->id,
            pickup: new Pickup(
                (string) env('FURGONETKA_SENDER_STREET'),
                (string) env('FURGONETKA_SENDER_POSTCODE'),
                (string) env('FURGONETKA_SENDER_CITY'),
                name: (string) env('FURGONETKA_SENDER_NAME'),
                countryCode: 'PL',
                email: (string) env('FURGONETKA_SENDER_EMAIL'),
                phone: (string) env('FURGONETKA_SENDER_PHONE'),
                point: env('FURGONETKA_SENDER_POINT'),
            ),
            receiver: new Receiver(
                name: trim($customer->getName() . ' ' . $customer->getSurname()),
                countryCode: 'PL',
                email: $customer->getEmail(),
                phone: self::nationalPhone($customer->getPhoneNumber()),
                point: (string) $order->getParcelPointCode(),
            ),
            parcels: [Parcel::package($width, $depth, $height, (float) env('FURGONETKA_PARCEL_WEIGHT', 5), null, 'Sadzonki piwonii')],
            userReferenceNumber: $order->getOrderId() . '/' . $order->getOrderYear(),
        );
    }

    public static function nationalPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 11 && str_starts_with($digits, '48')) {
            return substr($digits, 2);
        }

        return $digits;
    }

    private function reusablePackage(FurgonetkaApiClient $client, string $packageId): ?Package
    {
        try {
            $package = $client->fetchPackage($packageId);

            if ($package->isOrdered()) {
                return $package;
            }

            $client->deletePackage($package);
        } catch (FurgonetkaApiException) {
        }

        return null;
    }

    private function fetchLabel(FurgonetkaApiClient $client, Package $package): ?string
    {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return $client->fetchLabel($package)->bytes;
            } catch (FurgonetkaApiLabelNotReadyException) {
                sleep(2);
            }
        }

        return null;
    }

    private function failure(?string $packageId, string $error): array
    {
        return ['packageId' => $packageId, 'trackingNumber' => null, 'label' => null, 'error' => $error];
    }
}