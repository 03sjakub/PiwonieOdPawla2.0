<?php

namespace App\Managers;

use App\Repositories\HomeContentRepository;

class SeasonManager
{
    public const MIN_YEAR = 2020;
    public const MAX_YEAR = 2099;

    private ?int $savedYear = null;
    private bool $loaded = false;

    public function __construct(private HomeContentRepository $homeContentRepository) {}

    public function getOfferYear(): int
    {
        return $this->getSavedYear() ?? self::automaticYear();
    }

    public function getSavedYear(): ?int
    {
        if (!$this->loaded) {
            $this->loaded = true;

            try {
                $this->savedYear = self::parseYear($this->homeContentRepository->getAll()['season']['offerYear'] ?? null);
            } catch (\Throwable $e) {
                error_log('Season: ' . $e->getMessage());
            }
        }

        return $this->savedYear;
    }

    public function saveOfferYear(string $value): void
    {
        $value = trim($value);
        $year = self::parseYear($value);

        if ($value !== '' && $year === null) {
            throw new \DomainException('Wpisz rok z zakresu ' . self::MIN_YEAR . '–' . self::MAX_YEAR . '.');
        }

        $this->homeContentRepository->save('season', ['offerYear' => $year]);
        $this->savedYear = $year;
        $this->loaded = true;
    }

    public static function automaticYear(): int
    {
        return 2000 + OrderManager::seasonYear();
    }

    private static function parseYear(mixed $value): ?int
    {
        $year = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => self::MIN_YEAR, 'max_range' => self::MAX_YEAR],
        ]);

        return $year === false ? null : $year;
    }
}