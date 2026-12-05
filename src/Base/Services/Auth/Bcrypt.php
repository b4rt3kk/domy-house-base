<?php

declare(strict_types=1);

namespace Base\Services\Auth;

final class Bcrypt
{
    public function create(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    public function verify(string $password, ?string $hash): bool
    {
        return $hash !== null && password_verify($password, $hash);
    }
}
