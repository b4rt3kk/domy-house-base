<?php

namespace Base\Validator;

/** Numer rachunku krajowego z sumą kontrolną dla Polski. */
class Nrb extends AccountNumber
{
    protected array $messageTemplates = [
        self::INVALID_ACCOUNT_NO => 'Numer konta jest nieprawidłowy',
        self::INVALID_ACCOUNT_NO_LENGTH => 'Numer konta musi składać się dokładnie z 26 cyfr',
    ];
}
