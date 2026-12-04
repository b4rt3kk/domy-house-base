<?php

namespace Base\Validator;

use Laminas\Validator\AbstractValidator;

class Url extends AbstractValidator
{
    public const INVALID_URL = 'invalidUrl';

    protected $messageTemplates = [
        self::INVALID_URL => "Nieprawidłowy adres URL",
    ];

    /**
     * @var bool Czy wymagać schematu (http/https)?
     */
    protected $requireScheme = false;

    public function __construct($options = null)
    {
        parent::__construct($options);

        if (isset($options['requireScheme'])) {
            $this->requireScheme = (bool)$options['requireScheme'];
        }
    }

    public function isValid($value)
    {
        $this->setValue($value);

        if (WebsiteAddress::isValid($value, $this->requireScheme)) return true;
        $this->error(self::INVALID_URL);
        return false;
    }
}
