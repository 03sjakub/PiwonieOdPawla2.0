<?php

namespace Tests\Unit;

use App\Core\LanguageManager;
use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Entities\Shipment;
use App\Managers\FurgonetkaManager;
use App\Managers\MailManager;
use App\Managers\OrderManager;
use App\Managers\ShippingManager;
use App\Repositories\ShipmentRepository;
use PHPUnit\Framework\TestCase;

class ShippingManagerTest extends TestCase
{
    private object $repository;
    private object $gateway;
    private object $orders;
    private object $mail;

    protected function setUp(): void
    {
        $_SESSION = [];

        $this->repository = new class extends ShipmentRepository {
            public array $rows = [];

            public function __construct()
            {
            }

            public function findByOrderId(int $orderId): ?Shipment
            {
                return $this->rows[$orderId] ?? null;
            }

            public function findByOrderIds(array $orderIds): array
            {
                return array_intersect_key($this->rows, array_flip($orderIds));
            }

            public function save(Shipment $shipment): void
            {
                $this->rows[$shipment->getOrderId()] = $shipment;
            }

            public function saveSize(int $orderId, string $size): void
            {
                $current = $this->rows[$orderId] ?? null;

                if ($current === null || !$current->isSent()) {
                    $this->rows[$orderId] = new Shipment(['orderId' => $orderId, 'carrier' => 'inpost', 'size' => $size, 'status' => 'pending']);
                }
            }
        };

        $this->gateway = new class extends FurgonetkaManager {
            public bool $configured = true;
            public array $requests = [];
            public array $failFor = [];

            public function isConfigured(): bool
            {
                return $this->configured;
            }

            public int $batches = 0;

            public function sendMany(array $batch): array
            {
                $this->batches++;
                $results = [];

                foreach ($batch as $orderId => $item) {
                    $results[$orderId] = $this->sendOne($item['order'], $item['size'], $item['previousPackageId']);
                }

                return $results;
            }

            private function sendOne(Order $order, string $size, ?string $previousPackageId): array
            {
                $reference = $order->getOrderId() . '/' . $order->getOrderYear();
                $this->requests[] = ['reference' => $reference, 'size' => $size, 'point' => $order->getParcelPointCode(), 'previous' => $previousPackageId];

                if (in_array($reference, $this->failFor, true)) {
                    return ['packageId' => 'pkg-' . $reference, 'trackingNumber' => null, 'label' => null, 'error' => 'Brak paczkomatu'];
                }

                return ['packageId' => 'pkg-' . $reference, 'trackingNumber' => '6800' . count($this->requests), 'label' => '%PDF-label', 'error' => null];
            }
        };

        $this->orders = new class extends OrderManager {
            public array $orders = [];
            public array $customers = [];
            public array $roots = [];

            public function getRootCounts(array $orderIds): array
            {
                return array_intersect_key($this->roots, array_flip(array_map('intval', $orderIds)));
            }

            public function __construct()
            {
            }

            public function getOrder(int $id): ?Order
            {
                return $this->orders[$id] ?? null;
            }

            public function getOrderingCustomer(int $orderId): ?OrderingCustomer
            {
                return $this->customers[$orderId] ?? null;
            }
        };

        $this->mail = new class extends MailManager {
            public array $sent = [];

            public function sendWithAttachments(string $template, array $data, string $customerEmail, string $subject, array $attachments): void
            {
                $files = [];

                foreach ($attachments as $path => $name) {
                    $files[$name] = is_file($path) ? file_get_contents($path) : null;
                }

                $this->sent[] = compact('template', 'data', 'customerEmail', 'subject', 'files');
            }
        };

        putenv('SHOP_OWNER_EMAIL=owner@example.test');
    }

    protected function tearDown(): void
    {
        putenv('SHOP_OWNER_EMAIL');
    }

    private function manager(): ShippingManager
    {
        return new ShippingManager($this->repository, $this->gateway, $this->orders, $this->mail, new LanguageManager());
    }

    private function addOrder(int $id, string $delivery = 'inpost', ?string $point = 'KRA01M'): void
    {
        $this->orders->orders[$id] = new Order([
            'id' => $id,
            'orderId' => $id,
            'orderYear' => 27,
            'deliveryMethod' => $delivery,
            'parcelPointCode' => $point,
        ]);

        $this->orders->customers[$id] = new OrderingCustomer([
            'name' => 'Jan',
            'surname' => 'Kowalski',
            'email' => 'jan@example.test',
            'phoneNumber' => '+48 600-100-200',
        ]);
    }

    public function testSendsInpostOrdersAndMailsLabelsToOwner(): void
    {
        $this->addOrder(1);
        $this->addOrder(2);

        $report = $this->manager()->shipOrders([1, 2], 'c');

        $this->assertCount(2, $report['sent']);
        $this->assertSame(1, $this->gateway->batches);
        $this->assertSame('C', $this->repository->rows[1]->getSize());
        $this->assertTrue($this->repository->rows[2]->isSent());
        $this->assertSame('KRA01M', $this->gateway->requests[0]['point']);
        $this->assertSame('C', $this->gateway->requests[0]['size']);
        $this->assertCount(1, $this->mail->sent);
        $this->assertSame('owner@example.test', $this->mail->sent[0]['customerEmail']);
        $this->assertSame('%PDF-label', $this->mail->sent[0]['files']['etykieta-1-27.pdf']);
        $this->assertCount(2, $this->mail->sent[0]['files']);
    }

    public function testSkipsNonInpostOrdersAndAlreadySentShipments(): void
    {
        $this->addOrder(1, 'dpd', null);
        $this->addOrder(2);
        $this->repository->rows[2] = Shipment::sent(2, 'inpost', 'B', 'pkg', '1');

        $report = $this->manager()->shipOrders([1, 2, 3], 'B');

        $this->assertSame(3, $report['skipped']);
        $this->assertSame([], $this->gateway->requests);
        $this->assertSame([], $this->mail->sent);
    }

    public function testFailureIsStoredAndCanBeRetried(): void
    {
        $this->addOrder(5);
        $this->gateway->failFor = ['5/27'];

        $report = $this->manager()->shipOrders([5], 'A');

        $this->assertSame(['5/27' => 'Brak paczkomatu'], $report['failed']);
        $this->assertSame('error', $this->repository->rows[5]->getStatus());
        $this->assertCount(1, $this->mail->sent);

        $this->gateway->failFor = [];
        $report = $this->manager()->shipOrders([5], 'A');

        $this->assertCount(1, $report['sent']);
        $this->assertTrue($this->repository->rows[5]->isSent());
        $this->assertSame('pkg-5/27', $this->gateway->requests[1]['previous']);
    }

    public function testPhoneIsSentWithoutPolishPrefix(): void
    {
        $this->assertSame('600100200', FurgonetkaManager::nationalPhone('+48 600-100-200'));
        $this->assertSame('600100200', FurgonetkaManager::nationalPhone('600 100 200'));
    }

    public function testDoesNothingWhenGatewayIsNotConfigured(): void
    {
        $this->addOrder(1);
        $this->gateway->configured = false;

        $report = $this->manager()->shipOrders([1], 'B');

        $this->assertFalse($report['configured']);
        $this->assertSame([], $this->repository->rows);
        $this->assertSame([], $this->mail->sent);
    }

    public function testInvalidSizeFallsBackToDefault(): void
    {
        $this->assertSame(null, ShippingManager::parseSize('Z'));
        $this->assertSame(null, ShippingManager::parseSize(['A']));
        $this->assertSame('A', ShippingManager::parseSize(' a '));
    }

    public function testSavedSizeIsUsedUnlessOverridden(): void
    {
        $this->addOrder(1);
        $this->addOrder(2);
        $this->addOrder(3, 'dpd', null);
        $manager = $this->manager();

        $manager->saveSize(1, 'c');
        $manager->saveSize(2, 'A');
        $manager->saveSize(3, 'A');

        $this->assertTrue($this->repository->rows[1]->isPending());
        $this->assertSame(false, isset($this->repository->rows[3]));

        $manager->shipOrders([1]);
        $manager->shipOrders([2], 'B');

        $this->assertSame('C', $this->gateway->requests[0]['size']);
        $this->assertSame('B', $this->gateway->requests[1]['size']);
        $this->assertSame('C', $this->repository->rows[1]->getSize());

        $manager->saveSize(1, 'A');
        $this->assertSame('C', $this->repository->rows[1]->getSize());
    }

    public function testDefaultSizeDependsOnRootCount(): void
    {
        $this->addOrder(4);
        $this->addOrder(5);
        $this->orders->roots = [4 => 2, 5 => 3];

        $this->manager()->shipOrders([4, 5]);

        $this->assertSame('B', $this->gateway->requests[0]['size']);
        $this->assertSame('C', $this->gateway->requests[1]['size']);
        $this->assertSame('B', ShippingManager::sizeForRoots(0));
        $this->assertSame('C', ShippingManager::sizeForRoots(10));
    }

    public function testTrackingUrlOnlyForInpost(): void
    {
        $this->assertStringContainsString('680012', (string) Shipment::sent(1, 'inpost', 'B', 'p', '680012')->getTrackingUrl());
        $this->assertSame(null, Shipment::sent(1, 'dpd', 'B', 'p', '680012')->getTrackingUrl());
        $this->assertSame(null, Shipment::failed(1, 'inpost', 'B', 'x')->getTrackingUrl());
    }
}