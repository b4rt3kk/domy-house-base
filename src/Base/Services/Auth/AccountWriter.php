<?php

declare(strict_types=1);

namespace Base\Services\Auth;

interface AccountWriter extends AccountReader
{
    /** Run the registration callback with the new account inside the database transaction. */
    public function register(array $values, callable $registered): object;
}
