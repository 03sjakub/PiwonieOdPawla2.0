<?php

namespace App\Core;

use ReflectionClass;

class Container
{
    private array $bindings = [];
    private array $instances = [];

    public function bind(string $abstract, callable $factory): void
    {
        $abstract = trim($abstract, "\\");

        $this->bindings[$abstract] = $factory;
    }

    public function get(string $class)
    {
        $class = trim($class, "\\");

        if (isset($this->instances[$class])) {
            return $this->instances[$class];
        }

        if (isset($this->bindings[$class])) {
            $instance = ($this->bindings[$class])($this);

            $this->instances[$class] = $instance;

            return $instance;
        }

        $reflection = new ReflectionClass($class);

        if (!$reflection->getConstructor()) {
            $object = new $class();

            $this->instances[$class] = $object;

            return $object;
        }

        $dependencies = [];

        foreach ($reflection->getConstructor()->getParameters() as $param) {

            $type = $param->getType();

            if (!$type) {
                throw new \Exception("Cannot resolve: {$class}");
            }

            if ($type->isBuiltin()) {
                if ($param->isDefaultValueAvailable()) {
                    $dependencies[] = $param->getDefaultValue();
                    continue;
                }

                throw new \Exception(
                    "Cannot resolve built-in type: " .
                    $type->getName() .
                    " in " . $class .
                    ". Use binding (factory) instead."
                );
            }

            $dependencies[] = $this->get($type->getName());
        }

        $object = $reflection->newInstanceArgs($dependencies);

        $this->instances[$class] = $object;

        return $object;
    }
}