<?php

namespace Tests\Unit;

use App\Entities\Storage;
use App\Entities\StorageImages;
use App\Helpers\Seo;
use PHPUnit\Framework\TestCase;

class SeoTest extends TestCase
{
    private mixed $previousUrl;

    protected function setUp(): void
    {
        $this->previousUrl = $_ENV['APP_URL'] ?? null;
        $_ENV['APP_URL'] = 'https://sklep.test/podkatalog/';
    }

    protected function tearDown(): void
    {
        if ($this->previousUrl === null) {
            unset($_ENV['APP_URL']);
        } else {
            $_ENV['APP_URL'] = $this->previousUrl;
        }
    }

    private function product(array $data = []): Storage
    {
        return new Storage($data + [
                'peonyId' => 7,
                'peonyName' => 'Bartzella & "Złota"',
                'peonyPricePLN' => 120.5,
                'peonyPriceEUR' => 30,
                'quantity' => 4,
                'slug' => 'bartzella',
                'descriptionPL' => '<p>Żółta &amp; <strong>duża</strong></p><p>Pachnie</p>',
                'descriptionEN' => '',
                'mainImage' => 'main.jpg',
            ]);
    }

    public function testProductDataMatchesTheOffer(): void
    {
        $data = Seo::productData($this->product(), [new StorageImages(['filename' => 'main.jpg'])], 'pl', 'PLN');

        $this->assertSame('Bartzella & "Złota"', $data['name']);
        $this->assertSame('Żółta & duża Pachnie', $data['description']);
        $this->assertSame(['https://sklep.test/podkatalog/Public/img/photos/bartzella/main.jpg'], $data['image']);
        $this->assertSame('https://sklep.test/podkatalog/produkt/bartzella', $data['offers']['url']);
        $this->assertSame('120.50', $data['offers']['price']);
        $this->assertSame('PLN', $data['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $data['offers']['availability']);
    }

    public function testSoldOutProductInEuroWithoutDescriptionAndImages(): void
    {
        $data = Seo::productData($this->product(['quantity' => 0]), [], 'en', 'EUR');

        $this->assertSame('30.00', $data['offers']['price']);
        $this->assertSame('EUR', $data['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/OutOfStock', $data['offers']['availability']);
        $this->assertSame(false, isset($data['description']));
        $this->assertSame(false, isset($data['image']));
    }

    public function testSitemapListsPagesAndProducts(): void
    {
        $xml = Seo::sitemap([$this->product(), $this->product(['slug' => 'a&b', 'mainImage' => null])]);
        $document = new \DOMDocument();

        $this->assertTrue($document->loadXML($xml));

        $urls = [];

        foreach ($document->getElementsByTagNameNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'loc') as $loc) {
            $urls[] = $loc->textContent;
        }

        $this->assertSame('https://sklep.test/podkatalog/', $urls[0]);
        $this->assertTrue(in_array('https://sklep.test/podkatalog/produkt/bartzella', $urls, true));
        $this->assertTrue(in_array('https://sklep.test/podkatalog/produkt/a%26b', $urls, true));
        $this->assertSame(1, $document->getElementsByTagNameNS('http://www.google.com/schemas/sitemap-image/1.1', 'image')->length);
    }
}