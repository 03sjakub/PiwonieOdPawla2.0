<?php

namespace App\Core;

interface MenuInterface
{
    public function getButtons(): array;

    public function hasToggle(): bool;
}