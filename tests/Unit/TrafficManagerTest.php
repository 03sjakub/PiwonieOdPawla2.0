<?php

namespace Tests\Unit;

use App\Managers\TrafficManager;
use App\Repositories\VisitRepository;
use PHPUnit\Framework\TestCase;

class TrafficManagerTest extends TestCase
{
    private object $repository;
    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $_SESSION = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0) Chrome/140.0';
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'pl-PL';
        $_SERVER['HTTP_HOST'] = 'sklep.test:8080';

        $this->repository = new class extends VisitRepository {
            public array $visits = [];
            public array $dayRows = [];

            public function __construct() {}
            public function add(string $visitor, string $page, ?string $slug, ?string $referrer, string $visitedAt): void
            {
                $this->visits[] = compact('visitor', 'page', 'slug', 'referrer');
            }
            public function deleteOlderThan(string $date): void {}
            public function currentPages(string $since): array
            {
                return [
                    ['page' => 'produkt/{slug}', 'peonyName' => 'Bartzella', 'visitors' => 2],
                    ['page' => 'zamow', 'peonyName' => null, 'visitors' => 1],
                ];
            }
            public function days(string $since): array { return $this->dayRows; }
            public function topProducts(string $since, int $limit): array { return []; }
            public function topReferrers(string $since, int $limit): array { return []; }
            public function latest(int $limit): array { return [['page' => 'zamow', 'peonyName' => null, 'visitedAt' => '2026-01-02 15:04:05']]; }
        };
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_SESSION = [];
    }

    private function record(string $page, ?string $slug = null): void
    {
        (new TrafficManager($this->repository))->record($page, $slug);
    }

    public function testVisitorKeepsOneIdAndReferrerIsOnlyAHost(): void
    {
        $_SERVER['HTTP_REFERER'] = 'https://www.Google.com/search?q=tajne';
        $this->record('glowna');
        $_SERVER['HTTP_REFERER'] = 'http://sklep.test:8080/glowna';
        $this->record('produkt/{slug}', 'bartzella');

        $this->assertCount(2, $this->repository->visits);
        $this->assertSame($this->repository->visits[0]['visitor'], $this->repository->visits[1]['visitor']);
        $this->assertSame('google.com', $this->repository->visits[0]['referrer']);
        $this->assertSame(null, $this->repository->visits[1]['referrer']);
        $this->assertSame('bartzella', $this->repository->visits[1]['slug']);
    }

    public function testAdminBotsPostsAndTechnicalPagesAreNotCounted(): void
    {
        $this->record('panel');

        $_SESSION['user']['userStatus'] = 2;
        $this->record('glowna');
        $_SESSION = [];

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->record('zamow');
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; Googlebot/2.1)';
        $this->record('glowna');

        $this->assertSame([], $this->repository->visits);
    }

    public function testStatsFillMissingDaysAndSumOnlineVisitors(): void
    {
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d');
        $this->repository->dayRows = [['day' => $today, 'visitors' => 5, 'views' => 12]];

        $stats = (new TrafficManager($this->repository))->stats();

        $this->assertSame(3, $stats['online']);
        $this->assertSame('Bartzella', $stats['pages'][0]['name']);
        $this->assertSame('Oferta', $stats['pages'][1]['name']);
        $this->assertCount(TrafficManager::DAYS, $stats['days']);
        $this->assertSame(['day' => $today, 'visitors' => 5, 'views' => 12], $stats['today']);
        $this->assertSame(0, $stats['days'][0]['visitors']);
        $this->assertSame(['name' => 'Oferta', 'time' => '02.01 15:04'], $stats['latest'][0]);
    }
}