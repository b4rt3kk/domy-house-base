<?php

namespace Base\Validator;

class Pesel extends \Laminas\Validator\AbstractValidator
{    
    public const INVALID_PESEL = 'invalidPesel';
    public const INVALID_PESEL_LENGTH = 'invalidPeselLength';
    public const INVALID_PESEL_CHARACTERS = 'invalidPeselCharacters';

    protected array $messageTemplates = [
        self::INVALID_PESEL => "Numer PESEL jest nieprawidłowy",
        self::INVALID_PESEL_LENGTH => "Numer PESEL musi składać się dokładnie z 11 cyfr",
        self::INVALID_PESEL_CHARACTERS => "Numer PESEL może zawierać jedynie cyfry",
    ];
    
    protected $weights = PolishIdentifier::PESEL_WEIGHTS;

    public function isValid($value): bool
    {
        $this->setValue($value);
        if (!is_string($value)) {
            $this->error(self::INVALID_PESEL_CHARACTERS);
            return false;
        }
        $isValid = true;
        
        // sprawdzenie czy pesel zawiera jedynie cyfry
        if (!preg_match("#^[0-9]+$#D", $value)) {
            $this->error(self::INVALID_PESEL_CHARACTERS);
            $isValid = false;
        }
        
        // sprawdzenie czy PESEL jest odpowiedniej długości
        if (strlen($value) !== 11) {
            $this->error(self::INVALID_PESEL_LENGTH);
            $isValid = false;
        }
        
        if ($isValid && !$this->isControlSumValid($value)) {
            $this->error(self::INVALID_PESEL);
            $isValid = false;
        }
        
        return $isValid;
    }
    
    protected function isControlSumValid($value)
    {
        return PolishIdentifier::pesel($value, $this->getWeights());
    }
    
    protected function getWeights()
    {
        return $this->weights;
    }

    protected function setWeights($weights): void
    {
        $this->weights = $weights;
    }


}
