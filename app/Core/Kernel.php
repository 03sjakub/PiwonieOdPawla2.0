<?php

namespace App\Core;

class Kernel
{
    private array $middlewares = [];

    public function addMiddleware($middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    public function handle(callable $controller): void
    {
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            function ($next, $middleware) {
                return function () use ($middleware, $next) {
                    $middleware->handle($next);
                };
            },
            $controller
        );

        $pipeline();
    }
}