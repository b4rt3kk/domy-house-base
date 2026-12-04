<?php
declare(strict_types=1);

namespace Base\Validator;

final class PolishIdentifier
{
    public const PESEL_WEIGHTS = [1, 3, 7, 9, 1, 3, 7, 9, 1, 3, 1];

    public static function nip(mixed $value): bool
    {
        if (!is_string($value) || !preg_match('/^[0-9]{10}$/D', $value)) return false;
        $sum = 0;
        foreach ([6, 5, 7, 2, 3, 4, 5, 6, 7] as $i => $weight) $sum += $weight * (int) $value[$i];
        return $sum % 11 === (int) $value[9];
    }

    public static function pesel(mixed $value, array $weights = self::PESEL_WEIGHTS): bool
    {
        if (!is_string($value) || !preg_match('/^[0-9]{11}$/D', $value)) return false;
        $sum = 0;
        for ($i = 0; $i < 10; ++$i) $sum += $weights[$i] * (int) $value[$i];
        return (10 - $sum % 10) % 10 === (int) $value[10];
    }
}
