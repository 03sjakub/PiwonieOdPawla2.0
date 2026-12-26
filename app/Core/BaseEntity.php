<?php

namespace App\Core;

class BaseEntity
{
    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {

            if (!property_exists($this, $key)) continue;

            $prop = new \ReflectionProperty($this, $key);
            if (PHP_VERSION_ID < 80100) {
                $prop->setAccessible(true);
            }

            $type = $prop->getType();
            $typeName = $type ? $type->getName() : null;

            if ($typeName === \DateTime::class && $value !== null) {
                $prop->setValue($this, new \DateTime($value));
            } elseif ($typeName === 'array') {
                if (is_null($value) || $value === '') {
                    $prop->setValue($this, []);
                } elseif (is_string($value)) {
                    $prop->setValue($this, json_decode($value, true) ?? []);
                } else {
                    $prop->setValue($this, (array)$value);
                }
            } elseif ($value === null && $type && !$type->allowsNull()) {
                continue;
            } else {
                $prop->setValue($this, $value);
            }
        }
    }
}