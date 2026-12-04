<?php

namespace Tests\Unit;

use App\Helpers\Csrf;
use PHPUnit\Framework\TestCase;

class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsRandomAndStable(): void
    {
        $token = Csrf::token();

        $this->assertSame(64, strlen($token));
        $this->assertSame($token, Csrf::token());
    }

    public function testNewSessionGetsDifferentToken(): void
    {
        $first = Csrf::token();
        $_SESSION = [];

        $this->assertNotSame($first, Csrf::token());
    }

    public function testValidToken(): void
    {
        $this->assertTrue(Csrf::isValid(Csrf::token()));
    }

    public function testWrongTokenIsRejected(): void
    {
        Csrf::token();

        $this->assertFalse(Csrf::isValid(str_repeat('a', 64)));
        $this->assertFalse(Csrf::isValid(''));
        $this->assertFalse(Csrf::isValid(null));
        $this->assertFalse(Csrf::isValid(['array']));
    }

    public function testTokenIsRejectedWhenSessionHasNone(): void
    {
        $this->assertFalse(Csrf::isValid(''));
        $this->assertFalse(Csrf::isValid('anything'));
    }
}