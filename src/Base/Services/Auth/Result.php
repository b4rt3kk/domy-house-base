<?php

declare(strict_types=1);

namespace Base\Services\Auth;

final class Result
{
    public const SUCCESS = 1;
    public const FAILURE = 0;
    public const FAILURE_IDENTITY_NOT_FOUND = -1;
    public const FAILURE_CREDENTIAL_INVALID = -3;

    public function __construct(private int $code, private mixed $identity, private array $messages = [])
    {
    }

    public function isValid(): bool
    {
        return $this->code === self::SUCCESS;
    }

    public function getCode(): int
    {
        return $this->code;
    }

    public function getIdentity(): mixed
    {
        return $this->identity;
    }

    public function getMessages(): array
    {
        return $this->messages;
    }
}
