<?php

namespace App\Managers;

use App\Entities\DiggingEntry;
use App\Entities\Storage;
use App\Repositories\DiggingEntryRepository;
use App\Repositories\OrderItemsRepository;
use App\Repositories\OrderRepository;
use App\Repositories\StorageRepository;
use InvalidArgumentException;

class DiggingManager
{
    public const TYPES = [
        'ordered' => 'Piwonie z zamówień',
        'visible' => 'Widoczne piwonie',
        'all' => 'Wszystkie piwonie',
    ];
    public const SIZES = [
        '1_2' => '1/2',
        '2_3' => '2/3',
        '3_5' => '3/5',
    ];
    public const PURPOSES = [
        'sale' => 'Sprzedaż',
        'planting' => 'Sadzenie',
    ];
    public const ORDER_SIZES = ['3_5'];
    public const DISPLAY_SIZE_ORDER = ['3_5', '2_3', '1_2'];
    public const DEFAULT_TYPE = 'ordered';
    public const MAX_QUANTITY = 100000;
    private const TOKEN_SESSION_KEY = 'diggingTokens';
    private const TOKEN_HISTORY = 50;

    private DiggingEntryRepository $diggingEntryRepository;
    private OrderItemsRepository $orderItemsRepository;
    private OrderRepository $orderRepository;
    private StorageRepository $storageRepository;

    public function __construct(
        DiggingEntryRepository $diggingEntryRepository,
        OrderItemsRepository $orderItemsRepository,
        OrderRepository $orderRepository,
        StorageRepository $storageRepository
    ) {
        $this->diggingEntryRepository = $diggingEntryRepository;
        $this->orderItemsRepository = $orderItemsRepository;
        $this->orderRepository = $orderRepository;
        $this->storageRepository = $storageRepository;
    }

    public static function normalizeFilters(array $input): array
    {
        $type = $input['type'] ?? self::DEFAULT_TYPE;
        $size = $input['size'] ?? '';
        $purpose = $input['purpose'] ?? '';

        return [
            'type' => is_string($type) && isset(self::TYPES[$type]) ? $type : self::DEFAULT_TYPE,
            'year' => array_key_exists('year', $input) ? self::parseYear($input['year']) : OrderManager::seasonYear(),
            'size' => is_string($size) && isset(self::SIZES[$size]) ? $size : null,
            'purpose' => is_string($purpose) && isset(self::PURPOSES[$purpose]) ? $purpose : null,
        ];
    }

    public static function filtersToQuery(array $filters): array
    {
        return [
            'type' => $filters['type'],
            'year' => $filters['year'] === null ? '' : (string) $filters['year'],
            'size' => $filters['size'] ?? '',
            'purpose' => $filters['purpose'] ?? '',
        ];
    }

    public static function describeFilters(array $filters): array
    {
        return [
            'Piwonie' => self::TYPES[$filters['type']],
            'Rok' => $filters['year'] === null ? 'wszystkie' : (string) self::fullYear($filters['year']),
            'Rozmiar' => $filters['size'] === null ? 'wszystkie' : self::SIZES[$filters['size']],
            'Przeznaczenie' => $filters['purpose'] === null ? 'wszystkie' : self::PURPOSES[$filters['purpose']],
        ];
    }

    public static function dugForOrders(array $dugForSaleBySize): int
    {
        $total = 0;

        foreach (self::ORDER_SIZES as $size) {
            $total += (int) ($dugForSaleBySize[$size] ?? 0);
        }

        return $total;
    }

    public static function surplusBySize(int $ordered, array $dugForSaleBySize): array
    {
        $surplus = [];
        $forOrders = self::dugForOrders($dugForSaleBySize);

        foreach (self::DISPLAY_SIZE_ORDER as $size) {
            $dug = (int) ($dugForSaleBySize[$size] ?? 0);
            $surplus[$size] = in_array($size, self::ORDER_SIZES, true) ? 0 : $dug;
        }

        $remaining = max(0, $forOrders - $ordered);

        foreach (self::ORDER_SIZES as $size) {
            $surplus[$size] = min((int) ($dugForSaleBySize[$size] ?? 0), $remaining);
            $remaining -= $surplus[$size];
        }

        return $surplus;
    }

    public static function sizeLines(array $quantities, string $prefix = '', int $withoutSize = 0): array
    {
        $lines = [];

        foreach (self::DISPLAY_SIZE_ORDER as $size) {
            if (($quantities[$size] ?? 0) > 0) {
                $lines[] = self::SIZES[$size] . ': ' . $prefix . (int) $quantities[$size];
            }
        }

        if ($withoutSize > 0) {
            $lines[] = 'bez rozmiaru: ' . $prefix . $withoutSize;
        }

        return $lines;
    }

    public static function fullYear(int $year): int
    {
        return 2000 + $year;
    }

    private static function parseYear(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return OrderManager::seasonYear();
        }

        $value = trim((string) $value);

        if ($value === '' || $value === 'all') {
            return null;
        }

        if (!ctype_digit($value)) {
            return OrderManager::seasonYear();
        }

        $year = (int) $value;

        if ($year >= 2000) {
            $year -= 2000;
        }

        return $year >= 1 && $year <= 99 ? $year : OrderManager::seasonYear();
    }

    public function getYears(): array
    {
        $years = array_merge(
            $this->orderRepository->getOrderYears(),
            $this->diggingEntryRepository->getYears(),
            [OrderManager::seasonYear()]
        );

        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);

        return $years;
    }

    public function getReport(array $filters): array
    {
        $totals = [];

        foreach ($this->orderItemsRepository->getDiggingTotals($filters['year']) as $row) {
            $totals[(int) $row['peonyId']] = $row;
        }

        $products = [];

        foreach ($this->storageRepository->getAllPeonies() as $product) {
            $products[$product->getPeonyId()] = $product;
        }

        $entries = [];
        $dugForSaleBySize = [];

        foreach ($this->diggingEntryRepository->findForReport($filters['year'], null, null) as $entry) {
            if ($entry->getPurpose() === 'sale') {
                $dugForSaleBySize[$entry->getPeonyId()][$entry->getSize()] = ($dugForSaleBySize[$entry->getPeonyId()][$entry->getSize()] ?? 0) + $entry->getQuantity();
            }

            if (($filters['size'] === null || $entry->getSize() === $filters['size'])
                && ($filters['purpose'] === null || $entry->getPurpose() === $filters['purpose'])) {
                $entries[$entry->getPeonyId()][] = $entry;
            }
        }

        $peonyIds = match ($filters['type']) {
            'ordered' => array_keys($totals),
            'visible' => array_keys(array_filter($products, fn (Storage $product) => $product->isVisible())),
            default => array_keys($products),
        };

        if ($filters['size'] !== null || $filters['purpose'] !== null) {
            $peonyIds = array_values(array_filter($peonyIds, fn (int $peonyId) => isset($entries[$peonyId])));
        }

        $rows = [];

        foreach ($peonyIds as $peonyId) {
            $rows[] = $this->buildRow(
                $peonyId,
                $products[$peonyId] ?? null,
                $totals[$peonyId] ?? null,
                $entries[$peonyId] ?? [],
                $dugForSaleBySize[$peonyId] ?? []
            );
        }

        usort($rows, fn (array $a, array $b) => strcasecmp($a['peonyName'], $b['peonyName']) ?: $a['peonyId'] <=> $b['peonyId']);

        return $rows;
    }

    public static function rowsWithQuantities(array $rows): array
    {
        return array_values(array_filter(
            $rows,
            fn (array $row) => $row['ordered'] > 0 || $row['packed'] > 0 || $row['dugTotal'] > 0
        ));
    }

    public function getRow(int $peonyId, array $filters): ?array
    {
        foreach ($this->getReport($filters) as $row) {
            if ($row['peonyId'] === $peonyId) {
                return $row;
            }
        }

        return null;
    }

    private function buildRow(int $peonyId, ?Storage $product, ?array $totals, array $entries, array $dugForSaleBySize): array
    {
        $ordered = (int) ($totals['ordered'] ?? 0);
        $packed = (int) ($totals['packed'] ?? 0);
        $dug = ['sale' => 0, 'planting' => 0];
        $dugBySize = array_fill_keys(array_keys(self::SIZES), 0);
        $dugByPurposeSize = array_fill_keys(array_keys(self::PURPOSES), array_fill_keys(array_keys(self::SIZES), 0));

        foreach ($entries as $entry) {
            $dug[$entry->getPurpose()] = ($dug[$entry->getPurpose()] ?? 0) + $entry->getQuantity();
            $dugBySize[$entry->getSize()] = ($dugBySize[$entry->getSize()] ?? 0) + $entry->getQuantity();
            $dugByPurposeSize[$entry->getPurpose()][$entry->getSize()] = ($dugByPurposeSize[$entry->getPurpose()][$entry->getSize()] ?? 0) + $entry->getQuantity();
        }

        $dugForOrders = self::dugForOrders($dugForSaleBySize);
        $surplusBySize = self::surplusBySize($ordered, $dugForSaleBySize);
        $surplusWithoutSize = max(0, $packed - max($ordered, $dugForOrders));

        return [
            'peonyId' => $peonyId,
            'peonyName' => $product ? $product->getPeonyName() : (string) ($totals['peonyName'] ?? ''),
            'inStorage' => $product !== null,
            'hasOrders' => $totals !== null,
            'ordered' => $ordered,
            'packed' => $packed,
            'toDig' => max(0, $ordered - max($packed, $dugForOrders)),
            'surplus' => array_sum($surplusBySize) + $surplusWithoutSize,
            'surplusBySize' => $surplusBySize,
            'surplusWithoutSize' => $surplusWithoutSize,
            'dugSale' => $dug['sale'],
            'dugPlanting' => $dug['planting'],
            'dugTotal' => $dug['sale'] + $dug['planting'],
            'dugBySize' => $dugBySize,
            'dugByPurposeSize' => $dugByPurposeSize,
            'entries' => $entries,
        ];
    }

    public function saveEntry(array $input): DiggingEntry
    {
        $id = self::positiveInt($input['id'] ?? null);

        if ($id !== null) {
            $entry = $this->diggingEntryRepository->findById($id);

            if (!$entry) {
                throw new InvalidArgumentException('Ten wpis już nie istnieje. Mógł zostać usunięty.');
            }
        } else {
            $peonyId = self::positiveInt($input['peonyId'] ?? null);

            if ($peonyId === null || !$this->storageRepository->getProductById($peonyId)) {
                throw new InvalidArgumentException('Wybrana piwonia nie istnieje w magazynie.');
            }

            $entry = new DiggingEntry();
            $entry->setPeonyId($peonyId);
        }

        $year = self::positiveInt($input['year'] ?? null);

        if ($year !== null && $year >= 2000) {
            $year -= 2000;
        }

        if ($year === null || $year < 1 || $year > 99) {
            throw new InvalidArgumentException('Wybierz poprawny rok.');
        }

        $size = $input['size'] ?? null;

        if (!is_string($size) || !isset(self::SIZES[$size])) {
            throw new InvalidArgumentException('Wybierz rozmiar.');
        }

        $purpose = $input['purpose'] ?? null;

        if (!is_string($purpose) || !isset(self::PURPOSES[$purpose])) {
            throw new InvalidArgumentException('Wybierz przeznaczenie.');
        }

        $quantity = self::positiveInt($input['quantity'] ?? null);

        if ($quantity === null || $quantity > self::MAX_QUANTITY) {
            throw new InvalidArgumentException('Podaj ilość od 1 do ' . self::MAX_QUANTITY . '.');
        }

        $entry->setDiggingYear($year);
        $entry->setSize($size);
        $entry->setPurpose($purpose);
        $entry->setQuantity($quantity);

        if ($entry->getId() > 0) {
            $this->diggingEntryRepository->updateEntry($entry);
        } else {
            $entry->setId($this->diggingEntryRepository->insertEntry($entry));
        }

        return $entry;
    }

    public function deleteEntry(mixed $id): int
    {
        $id = self::positiveInt($id);
        $entry = $id !== null ? $this->diggingEntryRepository->findById($id) : null;

        if (!$entry) {
            throw new InvalidArgumentException('Ten wpis już nie istnieje. Mógł zostać usunięty.');
        }

        $this->diggingEntryRepository->deleteEntry($entry->getId());

        return $entry->getPeonyId();
    }

    public static function isRequestTokenUsed(mixed $token): bool
    {
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/', $token)) {
            throw new InvalidArgumentException('Formularz wygasł. Otwórz go ponownie.');
        }

        $used = $_SESSION['app'][self::TOKEN_SESSION_KEY] ?? [];

        return is_array($used) && in_array($token, $used, true);
    }

    public static function rememberRequestToken(string $token): void
    {
        $used = $_SESSION['app'][self::TOKEN_SESSION_KEY] ?? [];

        if (!is_array($used)) {
            $used = [];
        }

        $used[] = $token;
        $_SESSION['app'][self::TOKEN_SESSION_KEY] = array_slice($used, -self::TOKEN_HISTORY);
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,8}\z/', trim($value))) {
            return null;
        }

        return (int) trim($value);
    }
}