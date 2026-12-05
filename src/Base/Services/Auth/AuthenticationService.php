<?php

declare(strict_types=1);

namespace Base\Services\Auth;

use LogicException;

class AuthenticationService
{
    public function __construct(private IdentityStorage $storage, private ?AbstractAuthAdapter $adapter = null)
    {
    }

    public function getStorage(): IdentityStorage
    {
        return $this->storage;
    }

    public function getIdentity(): mixed
    {
        return $this->storage->read();
    }

    public function hasIdentity(): bool
    {
        return $this->getIdentity() !== null;
    }

    public function clearIdentity(): void
    {
        $this->storage->clear();
    }

    public function getAdapter(): ?AbstractAuthAdapter
    {
        return $this->adapter;
    }

    public function setAdapter(AbstractAuthAdapter $adapter): void
    {
        $this->adapter = $adapter;
    }

    public function authenticate(?AbstractAuthAdapter $adapter = null): Result
    {
        $adapter ??= $this->adapter;
        if ($adapter === null) {
            throw new LogicException('Authentication requires a credential adapter');
        }

        $result = $adapter->authenticate();
        if ($result->isValid()) {
            $this->storage->write($result->getIdentity());
        } else {
            $this->clearIdentity();
        }

        return $result;
    }
}
