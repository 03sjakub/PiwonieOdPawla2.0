<?php

namespace Tests\Unit;

use App\Core\ShoppingCartManager;
use App\Repositories\StorageRepository;
use PHPUnit\Framework\TestCase;

class ShoppingCartManagerTest extends TestCase
{
    private function manager(array $stock): ShoppingCartManager
    {
        $repository = new class($stock) extends StorageRepository {
            public function __construct(private array $stock)
            {
            }

            public function peonyStockById(int $id): ?int
            {
                return $this->stock[$id] ?? null;
            }
        };

        return new ShoppingCartManager($repository);
    }

    private function item(int $id, int $quantity, float $pln, float $eur): array
    {
        return [
            'peonyId' => $id,
            'title' => "Piwonia $id",
            'quantity' => $quantity,
            'pricePLN' => $pln,
            'priceEUR' => $eur,
            'availableStock' => 99,
            'imagePath' => '',
        ];
    }

    public function testCartWithAvailableProductsIsUnchanged(): void
    {
        $cart = ['items' => [$this->item(1, 2, 30, 7), $this->item(2, 1, 50, 12)]];

        $result = $this->manager([1 => 10, 2 => 5])->validateCart($cart, []);

        $this->assertCount(2, $result['cart']['items']);
        $this->assertEquals(110, $result['cart']['totalPricePLN']);
        $this->assertEquals(26, $result['cart']['totalPriceEUR']);
        $this->assertSame([], $result['messages']);
    }

    public function testAvailableStockIsRefreshed(): void
    {
        $cart = ['items' => [$this->item(1, 2, 30, 7)]];

        $result = $this->manager([1 => 4])->validateCart($cart, []);

        $this->assertSame(4, $result['cart']['items'][0]['availableStock']);
    }

    public function testUnavailableProductIsRemoved(): void
    {
        $cart = ['items' => [$this->item(1, 2, 30, 7), $this->item(2, 1, 50, 12)]];

        $result = $this->manager([1 => 0, 2 => 5])->validateCart($cart, []);

        $this->assertCount(1, $result['cart']['items']);
        $this->assertSame(2, $result['cart']['items'][0]['peonyId']);
        $this->assertEquals(50, $result['cart']['totalPricePLN']);
        $this->assertSame('unavailable', $result['messages'][0]['message']);
        $this->assertSame('Piwonia 1', $result['messages'][0]['product']);
    }

    public function testDeletedProductIsRemoved(): void
    {
        $cart = ['items' => [$this->item(7, 1, 30, 7)]];

        $result = $this->manager([])->validateCart($cart, []);

        $this->assertSame([], $result['cart']['items']);
        $this->assertEquals(0, $result['cart']['totalPricePLN']);
    }

    public function testQuantityIsReducedToAvailableStock(): void
    {
        $cart = ['items' => [$this->item(1, 5, 30, 7)]];

        $result = $this->manager([1 => 2])->validateCart($cart, []);

        $this->assertSame(2, $result['cart']['items'][0]['quantity']);
        $this->assertEquals(60, $result['cart']['totalPricePLN']);
        $this->assertEquals(14, $result['cart']['totalPriceEUR']);

        $message = $result['messages'][0];
        $this->assertSame('lessQuantity', $message['message']);
        $this->assertSame(5, $message['ordered']);
        $this->assertSame(2, $message['available']);
    }

    public function testEmptyCart(): void
    {
        $result = $this->manager([])->validateCart(['items' => []], []);

        $this->assertSame(['items' => [], 'totalPricePLN' => 0, 'totalPriceEUR' => 0], $result['cart']);
        $this->assertSame([], $result['messages']);
    }
}
