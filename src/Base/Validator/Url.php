<?php

namespace Base\Validator;

use Laminas\Validator\AbstractValidator;

class Url extends AbstractValidator
{
    public const INVALID_URL = 'invalidUrl';

    protected array $messageTemplates = [
        self::INVALID_URL => "Nieprawidłowy adres URL",
    ];

    /**
     * @var bool Czy wymagać schematu (http/https)?
     */
    protected $requireScheme = false;

    public function __construct($options = null)
    {
        $options = $options instanceof \Traversable ? iterator_to_array($options) : (array) $options;
        parent::__construct($options);

        if (isset($options['requireScheme'])) {
            $this->requireScheme = (bool)$options['requireScheme'];
        }
    }

    public function isValid($value): bool
    {
        $this->setValue($value);

        if (WebsiteAddress::isValid($value, $this->requireScheme)) return true;
        $this->error(self::INVALID_URL);
        return false;
    }
}
