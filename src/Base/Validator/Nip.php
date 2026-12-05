<?php

namespace Base\Validator;

class Nip extends \Laminas\Validator\AbstractValidator
{    
    public const INVALID_NIP = 'invalidNip';
    public const INVALID_NIP_LENGTH = 'invalidNipLength';
    public const INVALID_NIP_CHARACTERS = 'invalidNipCharacters';

    protected array $messageTemplates = [
        self::INVALID_NIP => "Numer NIP jest nieprawidłowy",
        self::INVALID_NIP_LENGTH => "Numer NIP musi składać się dokładnie z 10 cyfr",
        self::INVALID_NIP_CHARACTERS => "Numer NIP może zawierać jedynie cyfry",
    ];

    public function isValid($value): bool
    {
        $this->setValue($value);
        if (!is_string($value)) {
            $this->error(self::INVALID_NIP_CHARACTERS);
            return false;
        }
        $isValid = true;
        
        // sprawdzenie czy NIP zawiera jedynie cyfry
        if (!preg_match("#^[0-9]+$#D", $value)) {
            $this->error(self::INVALID_NIP_CHARACTERS);
            $isValid = false;
        }
        
        // sprawdzenie czy NIP jest odpowiedniej długości
        if (strlen($value) !== 10) {
            $this->error(self::INVALID_NIP_LENGTH);
            $isValid = false;
        }
        
        if ($isValid && !$this->isControlSumValid($value)) {
            $this->error(self::INVALID_NIP);
            $isValid = false;
        }
        
        return $isValid;
    }
    
    protected function isControlSumValid($value)
    {
        return PolishIdentifier::nip($value);
    }
}
