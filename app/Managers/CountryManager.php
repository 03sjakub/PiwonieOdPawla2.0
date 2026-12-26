<?php

namespace App\Managers;

class CountryManager
{
    private array $countries;

    public function __construct()
    {
        $path = __DIR__ . '/../../Public/data/countries.json';

        $this->countries = json_decode(
            file_get_contents($path),
            true
        );
    }

    public function getCountryName(string $countryCode, string $lang = 'pl'): string
    {
        return $this->countries[$countryCode]['name'][$lang]
            ?? $countryCode;
    }

    public function getCountry(string $countryCode): ?array
    {
        return $this->countries[$countryCode] ?? null;
    }

    public function getCountryNames(string $lang = 'pl'): array
    {
        return array_map(fn (array $country) => $country['name'][$lang], $this->countries);
    }

    public function getDocumentLanguage(string $countryCode): string
    {
        return strtoupper($countryCode) === 'PL' ? 'pl' : 'en';
    }
}