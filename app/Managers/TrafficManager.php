<?php

namespace App\Managers;

use App\Repositories\VisitRepository;

class TrafficManager
{
    public const ONLINE_MINUTES = 5;
    public const DAYS = 14;
    public const TOP_DAYS = 7;
    public const KEEP_DAYS = 90;
    public const COUNTDOWN = 'odliczanie';

    private const PAGES = [
        'glowna' => 'Strona główna',
        'zamow' => 'Oferta',
        'produkt/{slug}' => 'Produkt',
        'FaQ' => 'FAQ',
        'kontakt' => 'Kontakt',
        'regulamin' => 'Regulamin',
        'logowanie' => 'Logowanie',
        'rejestracja' => 'Rejestracja',
        'zamowienie' => 'Koszyk',
        'LoR' => 'Zamówienie: logowanie',
        'DoP' => 'Zamówienie: dostawa i płatność',
        'podsumowanie' => 'Zamówienie: podsumowanie',
        'info' => 'Zamówienie złożone',
        'konto' => 'Konto klienta',
        'historiaZamowien' => 'Historia zamówień',
        'szczegolyZamowienia' => 'Szczegóły zamówienia',
        self::COUNTDOWN => 'Strona z odliczaniem',
    ];

    private const BOTS = '~bot|crawl|spider|slurp|preview|monitor|facebookexternalhit|headless|curl|wget|python|java/|php~i';

    public function __construct(private VisitRepository $visitRepository) {}

    public function record(string $page, ?string $slug = null): void
    {
        if (!isset(self::PAGES[$page]) || !self::isCustomer()) {
            return;
        }

        if (!is_string($_SESSION['visitor'] ?? null)) {
            $_SESSION['visitor'] = bin2hex(random_bytes(8));
        }

        $this->visitRepository->add($_SESSION['visitor'], $page, $slug, self::referrer(), self::date('now'));

        if (random_int(1, 500) === 1) {
            $this->visitRepository->deleteOlderThan(self::date('-' . self::KEEP_DAYS . ' days'));
        }
    }

    public function stats(): array
    {
        $since = self::date('today -' . (self::DAYS - 1) . ' days');
        $topSince = self::date('today -' . (self::TOP_DAYS - 1) . ' days');
        $saved = array_column($this->visitRepository->days($since), null, 'day');
        $days = [];

        for ($i = self::DAYS - 1; $i >= 0; $i--) {
            $day = substr(self::date("today -$i days"), 0, 10);
            $days[] = [
                'day' => $day,
                'visitors' => (int) ($saved[$day]['visitors'] ?? 0),
                'views' => (int) ($saved[$day]['views'] ?? 0),
            ];
        }

        $online = array_map(
            fn(array $row) => ['name' => self::label($row), 'visitors' => (int) $row['visitors']],
            $this->visitRepository->currentPages(self::date('-' . self::ONLINE_MINUTES . ' minutes'))
        );

        return [
            'online' => array_sum(array_column($online, 'visitors')),
            'today' => $days[self::DAYS - 1],
            'days' => $days,
            'pages' => $online,
            'products' => $this->visitRepository->topProducts($topSince, 10),
            'referrers' => $this->visitRepository->topReferrers($topSince, 10),
            'latest' => array_map(
                fn(array $row) => ['name' => self::label($row), 'time' => self::time($row['visitedAt'])],
                $this->visitRepository->latest(10)
            ),
        ];
    }

    private static function isCustomer(): bool
    {
        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
            && ($_SESSION['user']['userStatus'] ?? 0) < 2
            && $agent !== ''
            && ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') !== ''
            && !str_contains($_SERVER['HTTP_SEC_PURPOSE'] ?? '', 'prefetch')
            && preg_match(self::BOTS, $agent) !== 1;
    }

    private static function referrer(): ?string
    {
        $host = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
        $own = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);

        if (!is_string($host) || $host === $own || preg_match('~\A[a-z0-9.-]{1,100}\z~i', $host) !== 1) {
            return null;
        }

        return preg_replace('~\Awww\.~', '', strtolower($host));
    }

    private static function label(array $row): string
    {
        return $row['peonyName'] ?? self::PAGES[$row['page']] ?? $row['page'];
    }

    private static function time(string $visitedAt): string
    {
        $date = new \DateTimeImmutable($visitedAt);

        return $date->format($date->format('Y-m-d') === substr(self::date('now'), 0, 10) ? 'H:i:s' : 'd.m H:i');
    }

    private static function date(string $change): string
    {
        return (new \DateTimeImmutable($change, new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d H:i:s');
    }
}