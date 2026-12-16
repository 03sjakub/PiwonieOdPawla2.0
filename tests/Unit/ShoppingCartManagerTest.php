<?php

namespace Tests\Unit;

use App\Core\ShoppingCartManager;
use App\Repositories\StorageRepository;
use PHPUnit\Framework\TestCase;

class ShoppingCartManagerTest extends TestCase
{
    private function manager(array $products): ShoppingCartManager
    {
        $repository = new class($products) extends StorageRepository {
            public function __construct(private array $products)
            {
            }

            public function getCartProduct(int $peonyId, bool $includeHidden = false): ?\App\Entities\Storage
            {
                $product = $this->products[$peonyId] ?? null;

                if ($product && !$includeHidden && ($product['visibility'] ?? 1) == 0) {
                    return null;
                }

                return $product ? new \App\Entities\Storage($product) : null;
            }
        };

        return new ShoppingCartManager($repository);
    }

    private function product(int $id, int $stock, float $pln, float $eur, ?string $filename = 'main.jpg'): array
    {
        return [
            'peonyId' => $id,
            'peonyName' => "Piwonia $id",
            'peonyPricePLN' => $pln,
            'peonyPriceEUR' => $eur,
            'quantity' => $stock,
            'slug' => "piwonia-$id",
            'mainImage' => $filename,
        ];
    }

    private function item(int|string $id, int|string $quantity, array $extra = []): array
    {
        return ['peonyId' => $id, 'quantity' => $quantity] + $extra;
    }

    public function testCartWithAvailableProducts(): void
    {
        $cart = ['items' => [$this->item(1, 2), $this->item(2, 1)]];

        $result = $this->manager([
            1 => $this->product(1, 10, 30, 7),
            2 => $this->product(2, 5, 50, 12),
        ])->validateCart($cart, []);

        $this->assertCount(2, $result['cart']['items']);
        $this->assertEquals(110, $result['cart']['totalPricePLN']);
        $this->assertEquals(26, $result['cart']['totalPriceEUR']);
        $this->assertSame([], $result['messages']);
    }

    public function testPriceNameAndImageComeFromDatabase(): void
    {
        $cart = ['items' => [$this->item(1, 2, [
            'title' => '<script>alert(1)</script>',
            'pricePLN' => 0.01,
            'priceEUR' => 0.01,
            'availableStock' => 999,
            'imagePath' => 'javascript:alert(1)',
        ])]];

        $result = $this->manager([1 => $this->product(1, 10, 30, 7)])->validateCart($cart, []);
        $item = $result['cart']['items'][0];

        $this->assertSame('Piwonia 1', $item['title']);
        $this->assertSame(30.0, $item['pricePLN']);
        $this->assertSame(7.0, $item['priceEUR']);
        $this->assertSame(10, $item['availableStock']);
        $this->assertSame('Public/img/thumbnails/piwonia-1/main.jpg', $item['imagePath']);
        $this->assertEquals(60, $result['cart']['totalPricePLN']);
    }

    public function testProductWithoutImageHasEmptyImagePath(): void
    {
        $cart = ['items' => [$this->item(1, 1)]];

        $result = $this->manager([1 => $this->product(1, 10, 30, 7, null)])->validateCart($cart, []);

        $this->assertSame('', $result['cart']['items'][0]['imagePath']);
    }

    public function testNegativeAndZeroQuantitiesAreRemoved(): void
    {
        $cart = ['items' => [$this->item(1, -5), $this->item(2, 0), $this->item(3, 1)]];

        $result = $this->manager([
            1 => $this->product(1, 10, 30, 7),
            2 => $this->product(2, 10, 30, 7),
            3 => $this->product(3, 10, 30, 7),
        ])->validateCart($cart, []);

        $this->assertCount(1, $result['cart']['items']);
        $this->assertSame(3, $result['cart']['items'][0]['peonyId']);
        $this->assertEquals(30, $result['cart']['totalPricePLN']);
    }

    public function testInvalidProductIdIsRemoved(): void
    {
        $cart = ['items' => [$this->item('abc', 1), $this->item(0, 1)]];

        $result = $this->manager([])->validateCart($cart, []);

        $this->assertSame([], $result['cart']['items']);
    }

    public function testUnavailableProductIsRemoved(): void
    {
        $cart = ['items' => [$this->item(1, 2), $this->item(2, 1)]];

        $result = $this->manager([
            1 => $this->product(1, 0, 30, 7),
            2 => $this->product(2, 5, 50, 12),
        ])->validateCart($cart, []);

        $this->assertCount(1, $result['cart']['items']);
        $this->assertSame(2, $result['cart']['items'][0]['peonyId']);
        $this->assertEquals(50, $result['cart']['totalPricePLN']);
        $this->assertSame('unavailable', $result['messages'][0]['message']);
        $this->assertSame('Piwonia 1', $result['messages'][0]['product']);
    }

    public function testDeletedProductIsRemoved(): void
    {
        $cart = ['items' => [$this->item(7, 1, ['title' => 'Stara piwonia'])]];

        $result = $this->manager([])->validateCart($cart, []);

        $this->assertSame([], $result['cart']['items']);
        $this->assertEquals(0, $result['cart']['totalPricePLN']);
        $this->assertSame('Stara piwonia', $result['messages'][0]['product']);
    }

    public function testQuantityIsReducedToAvailableStock(): void
    {
        $cart = ['items' => [$this->item(1, 5)]];

        $result = $this->manager([1 => $this->product(1, 2, 30, 7)])->validateCart($cart, []);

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

    public function testHiddenProductIsRejectedForGuest(): void
    {
        $_SESSION['user'] = ['userStatus' => 0];
        $cart = ['items' => [$this->item(7, 1)]];

        $result = $this->manager([
            7 => $this->product(7, 40, 120, 28) + ['visibility' => 0],
        ])->validateCart($cart, ['cart' => ['productUnavailable' => '%s']]);

        $this->assertCount(0, $result['cart']['items']);
        $this->assertNotEmpty($result['messages']);
    }

    public function testHiddenProductIsAllowedForAdmin(): void
    {
        $_SESSION['user'] = ['userStatus' => 2];
        $cart = ['items' => [$this->item(7, 1)]];

        $result = $this->manager([
            7 => $this->product(7, 40, 120, 28) + ['visibility' => 0],
        ])->validateCart($cart, ['cart' => ['productUnavailable' => '%s']]);

        $_SESSION['user'] = [];
        $this->assertCount(1, $result['cart']['items']);
    }

    public function testRepositoryQueriesFilterHiddenProductsUnlessAdmin(): void
    {
        $repository = new class extends StorageRepository {
            public array $queries = [];

            public function __construct()
            {
            }

            protected function selectOne(string $sql, array $params = [], ?string $types = null): ?array
            {
                $this->queries[] = $sql;
                return null;
            }
        };

        $repository->getCartProduct(7);
        $repository->getProductBySlug('ukryta');
        $repository->getCartProduct(7, true);
        $repository->getProductBySlug('ukryta', true);

        $this->assertStringContainsString('s.visibility = 1', $repository->queries[0]);
        $this->assertStringContainsString('visibility = 1', $repository->queries[1]);
        $this->assertFalse(str_contains($repository->queries[2], 'visibility'));
        $this->assertFalse(str_contains($repository->queries[3], 'visibility'));
    }
}