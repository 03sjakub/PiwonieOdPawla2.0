<?php

namespace Tests\Unit;

use App\Core\BaseRepository;
use PHPUnit\Framework\TestCase;

class BaseRepositoryTest extends TestCase
{
    public function testBooleansAreSentToTheDatabaseAsIntegers(): void
    {
        $repository = (new \ReflectionClass(BaseRepository::class))->newInstanceWithoutConstructor();
        $detectTypes = new \ReflectionMethod(BaseRepository::class, 'detectTypes');

        $this->assertSame('iiidss', $detectTypes->invoke($repository, [false, true, 5, 1.5, 'a', null]));
    }
}