<?php

namespace Tests\Unit;

use App\Middleware\RequestMiddleware;
use PHPUnit\Framework\TestCase;

class CsrfMiddlewareTest extends TestCase
{
    private string $originalMethod;

    protected function setUp(): void
    {
        $_SESSION = ['csrf_token' => 'valid-token'];
        $_POST = [];
        $this->originalMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        unset($_SERVER['HTTP_X_CSRF_TOKEN'], $_SERVER['HTTP_X_REQUESTED_WITH'], $_SERVER['HTTP_SEC_FETCH_MODE']);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = $this->originalMethod;
        unset($_SERVER['HTTP_X_CSRF_TOKEN'], $_SERVER['HTTP_X_REQUESTED_WITH'], $_SERVER['HTTP_SEC_FETCH_MODE']);
    }

    private function runMiddleware(): bool
    {
        $called = false;

        ob_start();
        (new RequestMiddleware())->handle(function () use (&$called) {
            $called = true;
        });
        ob_end_clean();

        return $called;
    }

    public function testGetRequestPassesWithoutToken(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $this->assertTrue($this->runMiddleware());
    }

    public function testPostWithValidFormTokenPasses(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['csrf_token'] = 'valid-token';

        $this->assertTrue($this->runMiddleware());
    }

    public function testPostWithValidHeaderTokenPasses(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        $this->assertTrue($this->runMiddleware());
    }

    public function testLanguageChangeIsSavedAndEndsWithRedirect(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['csrf_token' => 'valid-token', 'lang' => 'en'];

        $this->assertFalse($this->runMiddleware());
        $this->assertSame('en', $_SESSION['user']['lang']);
    }

    public function testOtherFormsAreNotRedirected(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['csrf_token' => 'valid-token', 'lang' => 'en', 'name' => 'x'];

        $this->assertTrue($this->runMiddleware());
    }

    public function testPostWithoutTokenIsRejected(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['lang'] = 'en';

        $this->assertFalse($this->runMiddleware());
        $this->assertTrue($_SESSION['app']['csrfExpired'] ?? false);
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function testPostWithWrongTokenIsRejected(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['csrf_token'] = 'other-token';

        $this->assertFalse($this->runMiddleware());
    }

    public function testAjaxPostWithWrongTokenIsRejected(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'other-token';

        $this->assertFalse($this->runMiddleware());
        $this->assertArrayNotHasKey('app', $_SESSION);
    }

    public function testFetchWithoutTokenGetsJsonInsteadOfRedirect(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_SEC_FETCH_MODE'] = 'cors';

        $this->assertFalse($this->runMiddleware());
        $this->assertArrayNotHasKey('app', $_SESSION);
    }
}