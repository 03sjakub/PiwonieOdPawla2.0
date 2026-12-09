<?php

namespace Tests\Unit;

use App\Core\CurrencyManager;
use App\Core\LanguageManager;
use App\Middleware\CurrencyMiddleware;
use App\Middleware\LanguageMiddleware;
use App\Middleware\RequestMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LanguageAndCurrencyTest extends TestCase
{
    private string $originalMethod;

    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST = [];
        $this->originalMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = $this->originalMethod;
        unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
    }

    private function runLanguageMiddleware(): void
    {
        $middleware = new LanguageMiddleware(new LanguageManager());
        $middleware->handle(function () {});
    }

    public static function acceptLanguageHeaders(): array
    {
        return [
            'polish browser' => ['pl-PL,pl;q=0.9,en-US;q=0.8,en;q=0.7', 'pl'],
            'english browser' => ['en-US,en;q=0.9,pl;q=0.8', 'en'],
            'german browser' => ['de-DE,de;q=0.9', 'en'],
            'polish preferred by quality' => ['en;q=0.5,pl;q=0.9', 'pl'],
            'uppercase tag' => ['PL-pl', 'pl'],
            'wildcard only' => ['*', 'pl'],
            'empty header' => ['', 'pl'],
        ];
    }

    #[DataProvider('acceptLanguageHeaders')]
    public function testFirstVisitLanguageFollowsBrowser(string $header, string $expected): void
    {
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $header;

        $this->runLanguageMiddleware();

        $this->assertSame($expected, $_SESSION['user']['lang']);
    }

    public function testMissingHeaderDefaultsToPolish(): void
    {
        $this->runLanguageMiddleware();

        $this->assertSame('pl', $_SESSION['user']['lang']);
    }

    public function testChosenLanguageIsKept(): void
    {
        $_SESSION['user']['lang'] = 'en';
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'pl-PL,pl';

        $this->runLanguageMiddleware();

        $this->assertSame('en', $_SESSION['user']['lang']);
    }

    public function testInvalidLanguageInSessionFallsBackToPolish(): void
    {
        $_SESSION['user']['lang'] = '../../index';

        $this->runLanguageMiddleware();

        $this->assertSame('pl', $_SESSION['user']['lang']);
    }

    public function testCurrencyStartsAsPln(): void
    {
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-US';

        $this->runLanguageMiddleware();
        (new CurrencyMiddleware())->handle(function () {});

        $this->assertSame('PLN', $_SESSION['user']['currency']);
    }

    public function testInvalidCurrencyInSessionFallsBackToPln(): void
    {
        $_SESSION['user']['currency'] = 'USD';

        (new CurrencyMiddleware())->handle(function () {});

        $this->assertSame('PLN', $_SESSION['user']['currency']);
    }

    public static function postedValues(): array
    {
        return [
            'english' => ['lang', 'en', 'en'],
            'polish' => ['lang', 'pl', 'pl'],
            'path traversal' => ['lang', '../../index', null],
            'unknown language' => ['lang', 'de', null],
            'euro' => ['currency', 'EUR', 'EUR'],
            'zloty' => ['currency', 'PLN', 'PLN'],
            'unknown currency' => ['currency', 'USD', null],
            'script in currency' => ['currency', '<script>', null],
        ];
    }

    #[DataProvider('postedValues')]
    public function testRequestMiddlewareAcceptsOnlyKnownValues(string $field, string $value, ?string $expected): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST[$field] = $value;
        $_SESSION['csrf_token'] = 'valid-token';
        $_POST['csrf_token'] = 'valid-token';

        (new RequestMiddleware())->handle(function () {});

        $this->assertSame($expected, $_SESSION['user'][$field] ?? null);
    }

    public function testRequestMiddlewareIgnoresGet(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_POST['lang'] = 'en';

        (new RequestMiddleware())->handle(function () {});

        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function testLanguageManagerTranslatesKeys(): void
    {
        $manager = new LanguageManager();

        $manager->setLanguage('pl');
        $this->assertSame('Kontakt', $manager->t('contact.title'));

        $manager->setLanguage('en');
        $this->assertSame('Contact', $manager->t('contact.title'));
    }

    public function testLanguageManagerReturnsKeyWhenMissing(): void
    {
        $manager = new LanguageManager();

        $this->assertSame('does.not.exist', $manager->t('does.not.exist'));
    }

    public function testLanguageManagerRejectsUnknownLanguage(): void
    {
        $manager = new LanguageManager();
        $manager->setLanguage('../../index');

        $this->assertSame('pl', $manager->getLanguage());
        $this->assertIsArray($manager->getTranslationsForLanguage('xx'));
    }

    public function testCurrencyManagerRejectsUnknownCurrency(): void
    {
        $manager = new CurrencyManager();

        $manager->setCurrency('EUR');
        $this->assertSame('EUR', $manager->getCurrency());

        $manager->setCurrency('USD');
        $this->assertSame('PLN', $manager->getCurrency());
        $this->assertSame('PLN', $_SESSION['user']['currency']);
    }
}
