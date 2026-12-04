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

    private static function actions(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $handle = self::body($reflection->getMethod('handle'));

        preg_match_all('/\$this->([a-zA-Z_]+)\(/', $handle, $matches);

        return array_values(array_unique($matches[1]));
    }

    public static function controllers(): array
    {
        return [
            'AdminController' => [AdminController::class],
            'AdminPanelController' => [AdminPanelController::class],
        ];
    }

    #[DataProvider('controllers')]
    public function testEveryAdminActionChecksPermissions(string $class): void
    {
        $reflection = new ReflectionClass($class);
        $actions = self::actions($class);

        $this->assertNotEmpty($actions);

        $missing = [];

        foreach ($actions as $action) {
            $body = self::body($reflection->getMethod($action));

            if (!str_contains($body, '$this->authorize()')) {
                $missing[] = $action;
            }
        }

        $this->assertSame([], $missing, "Actions of $class without \$this->authorize()");
    }
}