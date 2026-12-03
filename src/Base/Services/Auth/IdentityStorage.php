<?php

declare(strict_types=1);

namespace Base\Services\Auth;

use ArrayAccess;
use ArrayObject;

final class IdentityStorage
{
    private ArrayAccess $values;

    public function __construct(?ArrayAccess $values = null)
    {
        $this->values = $values ?? new ArrayObject();
    }

    public function read(): mixed
    {
        return $this->values['session'] ?? null;
    }

    public function write(mixed $identity): void
    {
        $this->values['session'] = $identity;
    }

    public function clear(): void
    {
        unset($this->values['session']);
    }
}
