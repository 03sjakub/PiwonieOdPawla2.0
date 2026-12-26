<?php

namespace Tests\Unit;

use App\Managers\SeasonManager;
use App\Repositories\HomeContentRepository;
use PHPUnit\Framework\TestCase;

class SeasonManagerTest extends TestCase
{
    private object $repository;

    protected function setUp(): void
    {
        $this->repository = new class extends HomeContentRepository {
            public array $content = [];
            public bool $broken = false;

            public function __construct() {}

            public function getAll(): array
            {
                if ($this->broken) {
                    throw new \RuntimeException('no table');
                }

                return $this->content;
            }

            public function save(string $name, array $content): void
            {
                $this->content[$name] = $content;
            }
        };
    }

    private function manager(): SeasonManager
    {
        return new SeasonManager($this->repository);
    }

    public function testYearIsAutomaticUntilOwnerSetsIt(): void
    {
        $this->assertSame(SeasonManager::automaticYear(), $this->manager()->getOfferYear());

        $this->repository->broken = true;
        $this->assertSame(SeasonManager::automaticYear(), $this->manager()->getOfferYear());
    }

    public function testSavedYearIsUsedAndEmptyFieldRestoresAutomaticYear(): void
    {
        $this->manager()->saveOfferYear(' 2031 ');
        $this->assertSame(2031, $this->manager()->getOfferYear());

        $this->manager()->saveOfferYear('');
        $this->assertSame(null, $this->manager()->getSavedYear());
        $this->assertSame(SeasonManager::automaticYear(), $this->manager()->getOfferYear());
    }

    public function testInvalidYearIsRejected(): void
    {
        foreach (['27', '20277', 'abc', '<b>2027</b>'] as $value) {
            $message = '';

            try {
                $this->manager()->saveOfferYear($value);
            } catch (\DomainException $e) {
                $message = $e->getMessage();
            }

            $this->assertNotSame('', $message, $value);
        }

        $this->assertSame([], $this->repository->content);
    }
}