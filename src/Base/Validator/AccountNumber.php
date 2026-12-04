<?php

namespace Base\Validator;

class AccountNumber extends \Laminas\Validator\AbstractValidator
{    
    const DEFAULT_COUNTRY_CODE = 'PL';
    
    public const INVALID_ACCOUNT_NO = 'invalidAccountNo';
    public const INVALID_ACCOUNT_NO_LENGTH = 'invalidAccountNoLength';

    protected array $messageTemplates = [
        self::INVALID_ACCOUNT_NO => "Numer konta jest nieprawidłowy",
        self::INVALID_ACCOUNT_NO_LENGTH => "Numer konta musi składać się z %length% cyfr",
        
    ];
    
    /** @var string[] */
    protected array $messageVariables = [
        'length' => 'length',
    ];
    
    protected $countryCode = self::DEFAULT_COUNTRY_CODE;
    
    protected $length;
    
    /**
     * Prawidłowa długość numeru konta bankowego (wraz z kodem kraju) w zależności od kodu kraju
     * @var array
     */
    protected array $countries = [
        'PL' => 28,
    ];
    
    protected $letterValues = [
        'A' => 10,
        'B' => 11,
        'C' => 12,
        'D' => 13,
        'E' => 14,
        'F' => 15,
        'G' => 16,
        'H' => 17,
        'I' => 18,
        'J' => 19,
        'K' => 20,
        'L' => 21,
        'M' => 22,
        'N' => 23,
        'O' => 24,
        'P' => 25,
        'Q' => 26,
        'R' => 27,
        'S' => 28,
        'T' => 29,
        'U' => 30,
        'V' => 31,
        'W' => 32,
        'X' => 33,
        'Y' => 34,
        'Z' => 35,
    ];
    
    public function getCountryCode()
    {
        return $this->countryCode;
    }

    public function setCountryCode($countryCode)
    {
        $countries = $this->getCountries();
        
        if (!isset($countries[strtoupper($countryCode)])) {
            throw new \Exception(sprintf("Kraj o kodzie %s nie jest obsługiwany przez walidator", $countryCode));
        }
        
        $this->countryCode = strtoupper($countryCode);
    }

    public function isValid($value): bool
    {
        $countryCode = $this->getCountryCode();
        $countries = $this->getCountries();
        
        $this->setValue($value);
        $isValid = true;
        
        // sprawdzenie czy numer konta jest odpowiedniej długości
        $accountNumberLength = $countries[$countryCode] - strlen($countryCode);
        $this->setLength($accountNumberLength);
        
        if (!is_string($value) || strlen($value) !== $accountNumberLength) {
            $this->error(self::INVALID_ACCOUNT_NO_LENGTH);
            
            $isValid = false;
        }
        
        if (!$isValid || !ctype_digit($value) || !$this->isControlSumValid($value)) {
            $this->error(self::INVALID_ACCOUNT_NO);
            
            $isValid = false;
        }
        
        return $isValid;
    }
    
    protected function isControlSumValid($value)
    {
        $country = $this->getCountryCode();
        $digits = substr($value, 2);
        foreach (str_split($country) as $letter) {
            $digits .= $this->getLetterValue($letter);
        }
        $digits .= substr($value, 0, 2);
        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }
        return $remainder === 1;
    }
    
    protected function getCountries()
    {
        return $this->countries;
    }
    
    protected function getLength()
    {
        return $this->length;
    }

    protected function setLength($length): void
    {
        $this->length = $length;
    }
    
    protected function getLetterValues()
    {
        return $this->letterValues;
    }

    protected function setLetterValues($letterValues): void
    {
        $this->letterValues = $letterValues;
    }
    
    protected function getLetterValue($letter)
    {
        $letterValues = $this->getLetterValues();
        
        if (!array_key_exists($letter, $letterValues)) {
            throw new \Exception(sprintf("Brak kodu liczbowego dla %s", $letter));
        }
        
        return $letterValues[$letter];
    }
}
