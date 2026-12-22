<?php

namespace Tests\Project;

use App\Entities\Client;
use App\Entities\DiggingEntry;
use App\Entities\LoggedClients;
use App\Entities\Order;
use App\Entities\Shipment;
use App\Entities\OrderingCustomer;
use App\Entities\OrderItems;
use App\Entities\Storage;
use App\Entities\StorageImages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Tests\Support\ProjectFiles;

class EntitySchemaTest extends TestCase
{
    private static function columns(string $table): array
    {
        $schema = file_get_contents(ProjectFiles::root() . '/database/schema.sql');

        if (!preg_match('/CREATE TABLE `' . preg_quote($table, '/') . '` \((.*?)\n\) ENGINE/s', $schema, $match)) {
            return [];
        }

        preg_match_all('/^\s*`([^`]+)`/m', $match[1], $columns);

        return $columns[1];
    }

    private static function properties(string $class): array
    {
        $properties = [];

        foreach ((new ReflectionClass($class))->getProperties() as $property) {
            if (!$property->isStatic()) {
                $properties[] = $property->getName();
            }
        }

        return $properties;
    }

    public static function entities(): array
    {
        return [
            'clients' => [Client::class, 'clients'],
            'diggingentries' => [DiggingEntry::class, 'diggingentries'],
            'loggedclients' => [LoggedClients::class, 'loggedclients'],
            'orders' => [Order::class, 'orders'],
            'shipments' => [Shipment::class, 'shipments'],
            'orderitems' => [OrderItems::class, 'orderitems'],
            'orderingcustomers' => [OrderingCustomer::class, 'orderingcustomers'],
            'storage' => [Storage::class, 'storage'],
            'storageimages' => [StorageImages::class, 'storageimages'],
        ];
    }

    #[DataProvider('entities')]
    public function testEntityPropertiesMatchTableColumns(string $class, string $table): void
    {
        $columns = self::columns($table);

        $this->assertNotEmpty($columns, "Table $table not found in database/schema.sql");

        $properties = array_values(array_diff(
            self::properties($class),
            defined($class . '::JOINED_FIELDS') ? $class::JOINED_FIELDS : []
        ));

        $this->assertSame(
            [],
            array_values(array_diff($properties, $columns)),
            "Properties of $class without a column in $table"
        );

        $this->assertSame(
            [],
            array_values(array_diff($columns, $properties)),
            "Columns of $table without a property in $class"
        );
    }
}