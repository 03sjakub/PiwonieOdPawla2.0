<?php

namespace Tests\Unit;

use App\Entities\DiggingEntry;
use App\Entities\Storage;
use App\Managers\DiggingManager;
use App\Managers\OrderManager;
use App\Repositories\DiggingEntryRepository;
use App\Repositories\OrderItemsRepository;
use App\Repositories\OrderRepository;
use App\Repositories\StorageRepository;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DiggingManagerTest extends TestCase
{
    private object $entries;

    protected function setUp(): void
    {
        $_SESSION = [];

        $this->entries = new class extends DiggingEntryRepository {
            public array $rows = [];
            public array $calls = [];
            private int $nextId = 1;

            public function __construct()
            {
            }

            public function findById(int $id): ?DiggingEntry
            {
                return isset($this->rows[$id]) ? clone $this->rows[$id] : null;
            }

            public function findForReport(?int $year, ?string $size, ?string $purpose): array
            {
                $this->calls[] = [$year, $size, $purpose];

                return array_values(array_filter($this->rows, fn (DiggingEntry $entry) =>
                    ($year === null || $entry->getDiggingYear() === $year)
                    && ($size === null || $entry->getSize() === $size)
                    && ($purpose === null || $entry->getPurpose() === $purpose)));
            }

            public function getYears(): array
            {
                return [24];
            }

            public function insertEntry(DiggingEntry $entry): int
            {
                $id = $this->nextId++;
                $entry->setId($id);
                $this->rows[$id] = clone $entry;

                return $id;
            }

            public function updateEntry(DiggingEntry $entry): void
            {
                $this->rows[$entry->getId()] = clone $entry;
            }

            public function deleteEntry(int $id): int
            {
                $existed = isset($this->rows[$id]);
                unset($this->rows[$id]);

                return $existed ? 1 : 0;
            }
        };
    }

    private function manager(): DiggingManager
    {
        $orderItems = new class extends OrderItemsRepository {
            public function __construct()
            {
            }

            public function getDiggingTotals(?int $orderYear): array
            {
                if ($orderYear === 26) {
                    return [
                        ['peonyId' => 1, 'peonyName' => 'Sarah Bernhardt', 'ordered' => '10', 'packed' => '4'],
                        ['peonyId' => 9, 'peonyName' => 'Old Name', 'ordered' => '3', 'packed' => '5'],
                    ];
                }

                return [];
            }
        };

        $orders = new class extends OrderRepository {
            public function __construct()
            {
            }

            public function getOrderYears(): array
            {
                return [26, 25];
            }
        };

        $storage = new class extends StorageRepository {
            public function __construct()
            {
            }

            public function getAllPeonies(): array
            {
                return [
                    new Storage(['peonyId' => 1, 'peonyName' => 'Sarah Bernhardt', 'visibility' => true]),
                    new Storage(['peonyId' => 2, 'peonyName' => 'Coral Charm', 'visibility' => true]),
                    new Storage(['peonyId' => 3, 'peonyName' => 'Hidden One', 'visibility' => false]),
                ];
            }

            public function getProductById(int $peonyId): ?Storage
            {
                return in_array($peonyId, [1, 2, 3], true) ? new Storage(['peonyId' => $peonyId]) : null;
            }
        };

        return new DiggingManager($this->entries, $orderItems, $orders, $storage);
    }

    private function assertRejected(callable $action): void
    {
        try {
            $action();
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
            return;
        }

        $this->fail('Expected InvalidArgumentException');
    }

    private function save(array $input): DiggingEntry
    {
        return $this->manager()->saveEntry($input + ['peonyId' => '1', 'year' => '26', 'size' => '1_2', 'quantity' => '120', 'purpose' => 'sale']);
    }

    public function testFiltersFallBackToSafeDefaults(): void
    {
        $this->assertSame(
            ['type' => 'ordered', 'year' => OrderManager::seasonYear(), 'size' => null, 'purpose' => null],
            DiggingManager::normalizeFilters([])
        );

        $this->assertSame(
            ['type' => 'ordered', 'year' => OrderManager::seasonYear(), 'size' => null, 'purpose' => null],
            DiggingManager::normalizeFilters(['type' => 'x', 'year' => "26' OR 1=1", 'size' => '9_9', 'purpose' => ['sale']])
        );

        $this->assertSame(
            ['type' => 'visible', 'year' => null, 'size' => '2_3', 'purpose' => 'planting'],
            DiggingManager::normalizeFilters(['type' => 'visible', 'year' => '', 'size' => '2_3', 'purpose' => 'planting'])
        );

        $this->assertSame(26, DiggingManager::normalizeFilters(['year' => '2026'])['year']);
        $this->assertSame(OrderManager::seasonYear(), DiggingManager::normalizeFilters(['year' => '100'])['year']);
    }

    public function testTypeFilterSelectsPeonies(): void
    {
        $names = fn (array $rows) => array_column($rows, 'peonyName');
        $manager = $this->manager();

        $this->assertSame(['Old Name', 'Sarah Bernhardt'], $names($manager->getReport(DiggingManager::normalizeFilters(['type' => 'ordered', 'year' => '26']))));
        $this->assertSame(['Coral Charm', 'Sarah Bernhardt'], $names($manager->getReport(DiggingManager::normalizeFilters(['type' => 'visible', 'year' => '26']))));
        $this->assertSame(['Coral Charm', 'Hidden One', 'Sarah Bernhardt'], $names($manager->getReport(DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26']))));
        $this->assertSame([], $manager->getReport(DiggingManager::normalizeFilters(['type' => 'ordered', 'year' => '20'])));
    }

    public function testRowsKeepTheExistingQuantitiesAndHandlePeoniesWithoutOrders(): void
    {
        $rows = $this->manager()->getReport(DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26']));
        $byId = array_column($rows, null, 'peonyId');

        $this->assertSame([10, 4, 6], [$byId[1]['ordered'], $byId[1]['packed'], $byId[1]['toDig']]);
        $this->assertSame([0, 0, 0, false], [$byId[2]['ordered'], $byId[2]['packed'], $byId[2]['toDig'], $byId[2]['hasOrders']]);

        $ordered = array_column($this->manager()->getReport(DiggingManager::normalizeFilters(['type' => 'ordered', 'year' => '26'])), null, 'peonyId');
        $this->assertSame([0, 2], [$ordered[9]['toDig'], $ordered[9]['surplus']]);
        $this->assertFalse($ordered[9]['inStorage']);
    }

    public function testEntriesAreGroupedFilteredAndSummed(): void
    {
        $this->save(['quantity' => '120', 'size' => '1_2', 'purpose' => 'sale']);
        $this->save(['quantity' => '80', 'size' => '2_3', 'purpose' => 'planting']);
        $this->save(['quantity' => '50', 'size' => '3_5', 'purpose' => 'sale', 'year' => '25']);
        $this->save(['peonyId' => '2', 'quantity' => '7']);

        $row = $this->manager()->getRow(1, DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26']));
        $this->assertCount(2, $row['entries']);
        $this->assertSame([120, 80, 200], [$row['dugSale'], $row['dugPlanting'], $row['dugTotal']]);
        $this->assertSame(['1_2' => 120, '2_3' => 80, '3_5' => 0], $row['dugBySize']);
        $this->assertSame(['2/3: 80', '1/2: 120'], DiggingManager::sizeLines($row['dugBySize']));
        $this->assertSame(['1/2: 120'], DiggingManager::sizeLines($row['dugByPurposeSize']['sale']));
        $this->assertSame(['2/3: 80'], DiggingManager::sizeLines($row['dugByPurposeSize']['planting']));

        $row = $this->manager()->getRow(1, DiggingManager::normalizeFilters(['type' => 'all', 'year' => '']));
        $this->assertSame(250, $row['dugTotal']);

        $row = $this->manager()->getRow(1, DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26', 'purpose' => 'sale', 'size' => '1_2']));
        $this->assertCount(1, $row['entries']);
        $this->assertSame(120, $row['dugTotal']);
        $this->assertSame([26, null, null], $this->entries->calls[count($this->entries->calls) - 1]);
    }

    public function testPdfRowsSkipPeoniesWithOnlyZeros(): void
    {
        $this->save(['peonyId' => '3', 'quantity' => '4', 'purpose' => 'planting']);

        $rows = $this->manager()->getReport(DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26']));
        $kept = array_column(DiggingManager::rowsWithQuantities($rows), 'peonyName');

        $this->assertSame(['Hidden One', 'Sarah Bernhardt'], $kept);
    }

    public function testToDigSubtractsTheLargerOfPackedAndDug35ForSale(): void
    {
        $filters = DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26']);

        $this->save(['quantity' => '3', 'purpose' => 'sale', 'size' => '3_5']);
        $this->save(['quantity' => '3', 'purpose' => 'sale', 'size' => '1_2']);
        $this->save(['quantity' => '2', 'purpose' => 'planting', 'size' => '2_3']);
        $this->save(['quantity' => '50', 'purpose' => 'sale', 'size' => '3_5', 'year' => '25']);
        $this->assertSame(6, $this->manager()->getRow(1, $filters)['toDig']);

        $this->save(['quantity' => '4', 'purpose' => 'sale', 'size' => '3_5']);
        $this->assertSame(3, $this->manager()->getRow(1, $filters)['toDig']);

        $this->save(['quantity' => '100', 'purpose' => 'sale', 'size' => '2_3']);
        $this->assertSame(3, $this->manager()->getRow(1, $filters)['toDig']);

        $filtered = $this->manager()->getRow(1, DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26', 'purpose' => 'planting', 'size' => '2_3']));
        $this->assertSame(3, $filtered['toDig']);
        $this->assertSame(2, $filtered['dugTotal']);

        $this->save(['quantity' => '14', 'purpose' => 'sale', 'size' => '3_5']);
        $row = $this->manager()->getRow(1, $filters);
        $this->assertSame([0, 114], [$row['toDig'], $row['surplus']]);
    }

    public function testSizeAndPurposeShowOnlyPeoniesWithMatchingEntries(): void
    {
        $this->save(['peonyId' => '1', 'size' => '1_2', 'purpose' => 'sale']);
        $this->save(['peonyId' => '2', 'size' => '2_3', 'purpose' => 'planting']);

        $names = fn (array $input) => array_column($this->manager()->getReport(DiggingManager::normalizeFilters($input + ['type' => 'all', 'year' => '26'])), 'peonyName');

        $this->assertSame(['Coral Charm', 'Hidden One', 'Sarah Bernhardt'], $names([]));
        $this->assertSame(['Sarah Bernhardt'], $names(['purpose' => 'sale']));
        $this->assertSame(['Coral Charm'], $names(['size' => '2_3']));
        $this->assertSame([], $names(['size' => '2_3', 'purpose' => 'sale']));
        $this->assertSame([], $names(['purpose' => 'sale', 'year' => '25']));
    }

    public function testOnly35CoversOrdersAndOtherSizesAreSurplus(): void
    {
        $this->assertSame(['3_5' => 2, '2_3' => 10, '1_2' => 30], DiggingManager::surplusBySize(19, ['3_5' => 21, '2_3' => 10, '1_2' => 30]));
        $this->assertSame(['3_5' => 0, '2_3' => 0, '1_2' => 0], DiggingManager::surplusBySize(25, ['3_5' => 21]));
        $this->assertSame(['3_5' => 0, '2_3' => 8, '1_2' => 0], DiggingManager::surplusBySize(0, ['2_3' => 8]));

        $this->save(['quantity' => '12', 'size' => '3_5', 'purpose' => 'sale']);
        $this->save(['quantity' => '4', 'size' => '1_2', 'purpose' => 'sale']);
        $this->save(['quantity' => '30', 'size' => '2_3', 'purpose' => 'planting']);

        $row = $this->manager()->getRow(1, DiggingManager::normalizeFilters(['type' => 'all', 'year' => '26']));
        $this->assertSame([6, ['3_5' => 2, '2_3' => 0, '1_2' => 4], 0], [$row['surplus'], $row['surplusBySize'], $row['surplusWithoutSize']]);
        $this->assertSame(['3/5: +2', '1/2: +4'], DiggingManager::sizeLines($row['surplusBySize'], '+', $row['surplusWithoutSize']));

        $old = array_column($this->manager()->getReport(DiggingManager::normalizeFilters(['type' => 'ordered', 'year' => '26'])), null, 'peonyId')[9];
        $this->assertSame([2, 2], [$old['surplus'], $old['surplusWithoutSize']]);
        $this->assertSame(['bez rozmiaru: +2'], DiggingManager::sizeLines($old['surplusBySize'], '+', $old['surplusWithoutSize']));
    }

    public function testInvalidEntriesAreRejected(): void
    {
        $invalid = [
            ['quantity' => '0'],
            ['quantity' => '-5'],
            ['quantity' => '1.5'],
            ['quantity' => 'abc'],
            ['quantity' => (string) (DiggingManager::MAX_QUANTITY + 1)],
            ['quantity' => ['1']],
            ['size' => '1/2'],
            ['size' => ''],
            ['purpose' => 'gift'],
            ['year' => '0'],
            ['year' => '1999x'],
            ['peonyId' => '99'],
            ['peonyId' => '0'],
        ];

        foreach ($invalid as $input) {
            $this->assertRejected(fn () => $this->save($input));
        }

        $this->assertSame([], $this->entries->rows);
    }

    public function testEditKeepsThePeonyAndDeletedEntriesAreReported(): void
    {
        $entry = $this->save([]);
        $updated = $this->save(['id' => (string) $entry->getId(), 'peonyId' => '2', 'quantity' => '90', 'purpose' => 'planting', 'year' => '2025']);

        $this->assertSame([1, 90, 'planting', 25], [$updated->getPeonyId(), $updated->getQuantity(), $updated->getPurpose(), $updated->getDiggingYear()]);
        $this->assertCount(1, $this->entries->rows);

        $this->assertSame(1, $this->manager()->deleteEntry((string) $entry->getId()));
        $this->assertRejected(fn () => $this->manager()->deleteEntry((string) $entry->getId()));
        $this->assertRejected(fn () => $this->manager()->deleteEntry('abc'));
    }

    public function testEditingAMissingEntryFails(): void
    {
        $this->assertRejected(fn () => $this->save(['id' => '42']));
    }

    public function testRequestTokensAreRememberedOnlyWhenTold(): void
    {
        $token = str_repeat('a', 32);

        $this->assertFalse(DiggingManager::isRequestTokenUsed($token));
        DiggingManager::rememberRequestToken($token);
        $this->assertTrue(DiggingManager::isRequestTokenUsed($token));

        $this->assertRejected(fn () => DiggingManager::isRequestTokenUsed('not-a-token'));
    }

    public function testYearsCombineOrdersEntriesAndTheSeason(): void
    {
        $years = $this->manager()->getYears();

        $this->assertTrue(in_array(OrderManager::seasonYear(), $years, true));
        $this->assertTrue(in_array(24, $years, true));
        $this->assertSame($years, array_values(array_unique($years)));
        $this->assertSame($years, (function (array $y) { rsort($y); return $y; })($years));
    }
}