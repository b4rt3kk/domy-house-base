<?php

declare(strict_types=1);

namespace Base\Cache;

use Closure;
use PDO;

/** A short-lived scope shared by the lookup and fill for a single computation. */
final class VersionedStorage implements StorageInterface
{
    private ?string $generation = null;
    private bool $bypass = false;

    public function __construct(
        private StorageInterface $storage,
        private PDO $connection,
        private Closure $readGeneration,
        private Closure $advanceGeneration
    ) {
    }

    private function key(string $key): ?string
    {
        if ($this->connection->inTransaction()) {
            $this->bypass = true;
        }
        if ($this->bypass) {
            return null;
        }
        $this->generation ??= ($this->readGeneration)($this->connection);
        return $this->generation . ':' . $key;
    }

    public function getItem(string $key): mixed
    {
        $key = $this->key($key);
        return $key === null ? null : $this->storage->getItem($key);
    }

    public function hasItem(string $key): bool
    {
        $key = $this->key($key);
        return $key !== null && $this->storage->hasItem($key);
    }

    public function setItem(string $key, mixed $value): bool
    {
        $key = $this->key($key);
        return $key !== null && $this->storage->setItem($key, $value);
    }

    public function addItem(string $key, mixed $value): bool
    {
        $key = $this->key($key);
        return $key !== null && $this->storage->addItem($key, $value);
    }

    public function flush(): void
    {
        ($this->advanceGeneration)($this->connection);
        // Keep the existing best-effort cleanup of files. Visibility is decided by the DB.
        StorageProvider::invalidate($this->storage);
    }
}
