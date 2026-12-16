<?php

namespace Tests\Project;

use App\Controllers\AdminController;
use App\Controllers\AdminPanelController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class AdminAuthorizationTest extends TestCase
{
    private static function body(ReflectionMethod $method): string
    {
        $lines = file($method->getFileName());

        return implode('', array_slice(
            $lines,
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1
        ));
    }

    public static function controllers(): array
    {
        return [
            'AdminController' => [AdminController::class],
            'AdminPanelController' => [AdminPanelController::class],
        ];
    }

    #[DataProvider('controllers')]
    public function testHandleAuthorizesBeforeAnyAction(string $class): void
    {
        $reflection = new ReflectionClass($class);
        $handle = self::body($reflection->getMethod('handle'));

        $authorize = strpos($handle, '$this->authorize();');
        $switch = strpos($handle, 'switch');

        $this->assertTrue($authorize !== false, "$class::handle() does not call \$this->authorize()");
        $this->assertTrue($switch !== false && $authorize < $switch, "$class::handle() must authorize before dispatching");
    }

    #[DataProvider('controllers')]
    public function testActionsAreNotPublic(string $class): void
    {
        $reflection = new ReflectionClass($class);
        $public = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() === $class && !in_array($method->getName(), ['__construct', 'handle'], true)) {
                $public[] = $method->getName();
            }
        }

        $this->assertSame([], $public, "Public methods of $class bypass handle()");
    }
}