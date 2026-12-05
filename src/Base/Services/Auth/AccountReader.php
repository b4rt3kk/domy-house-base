<?php

declare(strict_types=1);

namespace Base\Services\Auth;

/** Supplies the application's account entity on password and OAuth lookups. */
interface AccountReader
{
    /** Apply the configured account filters before returning a credential candidate. */
    public function byLogin(string $login, string $column, array $conditions): ?object;

    public function byId(int $id): ?object;
}
