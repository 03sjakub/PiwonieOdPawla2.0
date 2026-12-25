<?php

namespace App\Helpers;

use App\Entities\Storage;

class Seo
{
    private const DEFAULT_URL = 'https://www.piwonieodpawla.com';
    private const STATIC_PAGES = ['', 'zamow', 'FaQ', 'kontakt', 'regulamin'];

    public static function absoluteUrl(string $path = ''): string
    {
        $base = trim((string) env('APP_URL', self::DEFAULT_URL));

        if (!preg_match('~\Ahttps?://~i', $base)) {
            $base = 'https://' . $base;
        }

        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    public static function productData(Storage $product, array $images, string $lang, string $currency): array
    {
        $currency = $currency === 'EUR' ? 'EUR' : 'PLN';
        $url = self::productUrl($product);
        $description = self::plainText($product->getDescription($lang));

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->getPeonyName(),
            'sku' => (string) $product->getPeonyId(),
            'url' => $url,
        ];

        if ($description !== '') {
            $data['description'] = $description;
        }

        foreach ($images as $image) {
            $data['image'][] = self::imageUrl($product, $image->getFilename());
        }

        $data['offers'] = [
            '@type' => 'Offer',
            'url' => $url,
            'price' => number_format($product->getPrice($currency), 2, '.', ''),
            'priceCurrency' => $currency,
            'availability' => 'https://schema.org/' . ($product->getQuantity() > 0 ? 'InStock' : 'OutOfStock'),
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => [
                '@type' => 'Organization',
                'name' => 'Piwonie od Pawła',
            ],
        ];

        return $data;
    }

    public static function sitemap(array $products): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        foreach (self::STATIC_PAGES as $page) {
            $xml .= '<url><loc>' . self::xml(self::absoluteUrl($page)) . '</loc></url>' . "\n";
        }

        foreach ($products as $product) {
            $xml .= '<url><loc>' . self::xml(self::productUrl($product)) . '</loc>';

            if ($product->getMainImage()) {
                $xml .= '<image:image><image:loc>'
                    . self::xml(self::imageUrl($product, $product->getMainImage()))
                    . '</image:loc></image:image>';
            }

            $xml .= '</url>' . "\n";
        }

        return $xml . '</urlset>' . "\n";
    }

    public static function productPath(Storage $product): string
    {
        return 'produkt/' . rawurlencode($product->getSlug());
    }

    private static function productUrl(Storage $product): string
    {
        return self::absoluteUrl(self::productPath($product));
    }

    private static function imageUrl(Storage $product, string $filename): string
    {
        return self::absoluteUrl('Public/img/photos/' . rawurlencode($product->getSlug()) . '/' . rawurlencode($filename));
    }

    private static function plainText(string $html): string
    {
        $html = preg_replace('~<(/p|/li|/h[1-6]|/blockquote|br)\b[^>]*>~i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}