<?php

declare(strict_types=1);

namespace Base\Cache;

interface StorageInterface
{
    public function hasItem(string $key): bool;

    public function getItem(string $key): mixed;

    public function setItem(string $key, mixed $value): bool;

    public function addItem(string $key, mixed $value): bool;

    public function flush(): void;
}
