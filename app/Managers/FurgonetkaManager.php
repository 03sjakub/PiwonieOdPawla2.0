<?php

namespace App\Managers;

use App\Entities\Order;
use App\Entities\OrderingCustomer;
use VeryCodeCom\FurgonetkaApi\Auth\Store\FileTokenStore;
use VeryCodeCom\FurgonetkaApi\Command\PollingPolicy;
use VeryCodeCom\FurgonetkaApi\Dto\Package;
use VeryCodeCom\FurgonetkaApi\Dto\Parcel;
use VeryCodeCom\FurgonetkaApi\Dto\Pickup;
use VeryCodeCom\FurgonetkaApi\Dto\Receiver;
use VeryCodeCom\FurgonetkaApi\Dto\ShipmentRequest;
use VeryCodeCom\FurgonetkaApi\Enum\AgreementOwner;
use VeryCodeCom\FurgonetkaApi\Enum\Carrier;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiBadRequestException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiCommandTimeoutException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiConflictException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiHttpException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiNotFoundException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiReauthorizationRequiredException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiValidationException;
use VeryCodeCom\FurgonetkaApi\FurgonetkaApiClient;
use VeryCodeCom\FurgonetkaApi\FurgonetkaApiConfig;

class FurgonetkaManager
{
    public const PARCEL_DIMENSIONS = [
        'A' => [36, 60, 7],
        'B' => [36, 60, 18],
        'C' => [36, 60, 38],
    ];

    public const PARCEL_WEIGHTS = [
        'A' => 5.0,
        'B' => 10.0,
        'C' => 15.0,
    ];

    private const SENDER_ENV = [
        'FURGONETKA_SENDER_NAME',
        'FURGONETKA_SENDER_STREET',
        'FURGONETKA_SENDER_POSTCODE',
        'FURGONETKA_SENDER_CITY',
        'FURGONETKA_SENDER_EMAIL',
        'FURGONETKA_SENDER_PHONE',
    ];

    private const ORDER_CHUNK = 100;
    private const ORDER_TIMEOUT = 45.0;
    private const STILL_ORDERING = 'Furgonetka jeszcze zamawia przesyłkę. Odczekaj chwilę i kliknij „Ponów wysyłkę do Furgonetki”, sklep sprawdzi wynik i nie zamówi jej drugi raz.';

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

    public function sendMany(array $batch, ?callable $onCreated = null, ?callable $onOrdering = null): array
    {
        $results = [];

        try {
            $client = $this->client ??= self::createClient();
            $serviceId = $this->inpostServiceId($client);
        } catch (\Throwable $e) {
            $error = $this->describe($e);

            foreach ($batch as $orderId => $item) {
                $results[$orderId] = $this->failure($item['previousPackageId'] ?? null, $error, $item['previousCommandUuid'] ?? null);
            }

            return $results;
        }

        $toOrder = [];
        $ordered = [];

        foreach ($batch as $orderId => $item) {
            $previousPackageId = $item['previousPackageId'] ?? null;
            $previousCommandUuid = $item['previousCommandUuid'] ?? null;

            try {
                if ($previousPackageId !== null) {
                    $previous = $this->previousPackage($client, $previousPackageId, $previousCommandUuid);

                    if ($previous instanceof Package) {
                        $ordered[$orderId] = $previous;
                        continue;
                    }

                    if ($previous !== null) {
                        $results[$orderId] = $this->failure($previousPackageId, $previous, $previousCommandUuid);
                        continue;
                    }
                }

                $package = $client->createPackage($this->buildRequest($serviceId, $item['order'], $item['customer'], $item['size']));
            } catch (\Throwable $e) {
                $results[$orderId] = $this->failure(null, $this->describe($e));
                continue;
            }

            try {
                if ($onCreated !== null) {
                    $onCreated($orderId, (string) $package->id);
                }
            } catch (\Throwable $e) {
                error_log('Furgonetka: nie zapisano przesyłki ' . $package->id . ': ' . $e->getMessage());
                $results[$orderId] = $this->failure(null, $this->discardUnsaved($client, $package));
                continue;
            }

            $toOrder[$orderId] = $package;
        }

        foreach (array_chunk($toOrder, self::ORDER_CHUNK, true) as $chunk) {
            $uuid = self::uuid();

            if ($onOrdering !== null) {
                foreach (array_keys($chunk) as $orderId) {
                    $onOrdering($orderId, $uuid);
                }
            }

            try {
                $result = $client->orderPackages(array_values($chunk), uuid: $uuid, policy: new PollingPolicy(1.0, 1.5, 5.0, self::ORDER_TIMEOUT));

                foreach ($chunk as $orderId => $package) {
                    $errors = $result->errorsFor((string) $package->id);

                    if ($errors) {
                        $results[$orderId] = $this->failure($package->id, implode('; ', array_map('strval', $errors)), $uuid);
                    } elseif ($result->hasFailed() || $result->isCancelled()) {
                        $general = $result->generalErrors() ?: $result->errors;
                        $results[$orderId] = $this->failure($package->id, $general ? implode('; ', array_map('strval', $general)) : 'Furgonetka nie przyjęła zamówienia przesyłki.', $uuid);
                    } else {
                        $ordered[$orderId] = $package;
                    }
                }
            } catch (FurgonetkaApiCommandTimeoutException) {
                foreach ($chunk as $orderId => $package) {
                    $results[$orderId] = $this->failure($package->id, self::STILL_ORDERING, $uuid);
                }
            } catch (\Throwable $e) {
                $error = $this->describe($e);

                foreach ($chunk as $orderId => $package) {
                    $results[$orderId] = $this->failure($package->id, $error, $uuid);
                }
            }
        }

        $missingLabels = [];

        foreach ($ordered as $orderId => $package) {
            $results[$orderId] = [
                'packageId' => (string) $package->id,
                'trackingNumber' => $this->trackingNumber($client, $package),
                'label' => $this->tryLabel($client, $package),
                'error' => null,
                'commandUuid' => null,
            ];

            if ($results[$orderId]['label'] === null) {
                $missingLabels[] = $orderId;
            }
        }

        if ($missingLabels) {
            sleep(3);

            foreach ($missingLabels as $orderId) {
                $results[$orderId]['label'] = $this->tryLabel($client, $ordered[$orderId]);
                $results[$orderId]['trackingNumber'] ??= $this->trackingNumber($client, $ordered[$orderId]);
            }
        }

        return $results;
    }

    public function buildRequest(int $serviceId, Order $order, OrderingCustomer $customer, string $size): ShipmentRequest
    {
        [$width, $depth, $height] = self::PARCEL_DIMENSIONS[$size] ?? self::PARCEL_DIMENSIONS['B'];

        return new ShipmentRequest(
            serviceId: $serviceId,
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
            parcels: [Parcel::package($width, $depth, $height, self::PARCEL_WEIGHTS[$size] ?? self::PARCEL_WEIGHTS['B'], null, '')],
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

    private function previousPackage(FurgonetkaApiClient $client, string $packageId, ?string $commandUuid): Package|string|null
    {
        try {
            $package = $client->fetchPackage($packageId);
        } catch (FurgonetkaApiBadRequestException|FurgonetkaApiNotFoundException) {
            return null;
        } catch (FurgonetkaApiException $e) {
            return 'Nie udało się sprawdzić poprzedniej przesyłki ' . $packageId . ': ' . $this->describe($e);
        }

        if ($package->isOrdered()) {
            return $package;
        }

        if ($commandUuid !== null) {
            try {
                $command = $client->fetchOrderCommand($commandUuid);
            } catch (FurgonetkaApiException $e) {
                return 'Nie udało się sprawdzić poprzedniego zamówienia przesyłki: ' . $this->describe($e);
            }

            if (!$command->isFinished()) {
                return self::STILL_ORDERING;
            }

            if ($command->isSuccessful() && !$command->errorsFor((string) $package->id)) {
                return $package;
            }
        }

        try {
            $client->deletePackage($package);
        } catch (FurgonetkaApiException $e) {
            return 'Nie udało się usunąć poprzedniej przesyłki ' . $packageId . ' z koszyka Furgonetki, sprawdź ją w panelu: ' . $this->describe($e);
        }

        return null;
    }

    private function discardUnsaved(FurgonetkaApiClient $client, Package $package): string
    {
        try {
            $client->deletePackage($package);

            return 'Nie udało się zapisać przesyłki w bazie sklepu, więc została usunięta z Furgonetki. Sprawdź, czy wykonano migracje bazy, i ponów wysyłkę.';
        } catch (FurgonetkaApiException) {
            return 'Nie udało się zapisać przesyłki ' . $package->id . ' w bazie sklepu ani usunąć jej z Furgonetki. Usuń ją ręcznie z koszyka Furgonetki przed ponowieniem.';
        }
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function inpostServiceId(FurgonetkaApiClient $client): int
    {
        $services = $client->listServices();
        $service = $services->first(Carrier::InPost, AgreementOwner::Furgonetka) ?? $services->first(Carrier::InPost);

        if ($service === null || $service->id === null) {
            throw new \RuntimeException('Konto Furgonetki nie ma usługi InPost Paczkomaty.');
        }

        return (int) $service->id;
    }

    private function trackingNumber(FurgonetkaApiClient $client, Package $package): ?string
    {
        try {
            return $client->fetchPackage($package)->waybillNumbers()[0] ?? null;
        } catch (FurgonetkaApiException) {
            return null;
        }
    }

    private function tryLabel(FurgonetkaApiClient $client, Package $package): ?string
    {
        try {
            return $client->fetchLabel($package)->bytes;
        } catch (FurgonetkaApiException) {
            return null;
        }
    }

    private function describe(\Throwable $e): string
    {
        return match (true) {
            $e instanceof FurgonetkaApiConflictException => 'Regulamin InPost nie jest zaakceptowany. Zaakceptuj go w panelu Furgonetki i ponów wysyłkę.',
            $e instanceof FurgonetkaApiReauthorizationRequiredException => 'Sesja Furgonetki wygasła. Kliknij „Połącz z Furgonetką” nad listą zamówień.',
            $e instanceof FurgonetkaApiValidationException => implode('; ', $e->errors),
            $e instanceof FurgonetkaApiHttpException => $e->errors ? implode('; ', array_map('strval', $e->errors)) : $e->getMessage(),
            $e instanceof FurgonetkaApiException, $e instanceof \RuntimeException => $e->getMessage(),
            default => $this->unexpected($e),
        };
    }

    private function unexpected(\Throwable $e): string
    {
        error_log('Furgonetka: ' . $e->getMessage());

        return 'Nieoczekiwany błąd połączenia z Furgonetką.';
    }

    private function failure(?string $packageId, string $error, ?string $commandUuid = null): array
    {
        return ['packageId' => $packageId, 'trackingNumber' => null, 'label' => null, 'error' => $error, 'commandUuid' => $commandUuid];
    }
}