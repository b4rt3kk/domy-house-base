<?php

declare(strict_types=1);

namespace Base\Services\Auth;

use RuntimeException;

final class BrowserIdentityStorage extends IdentityStorage
{
    public function write(mixed $identity): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !session_regenerate_id(true)) {
            throw new RuntimeException('Cannot establish a new authenticated browser session');
        }

        parent::write($identity);
    }
}
