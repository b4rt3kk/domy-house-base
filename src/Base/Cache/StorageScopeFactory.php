<?php

declare(strict_types=1);

namespace Base\Cache;

use PDO;

/** Obtain one cache scope per read/compute/publish operation. */
interface StorageScopeFactory
{
    public function open(?PDO $connection = null): StorageInterface;
}
