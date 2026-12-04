<?php

declare(strict_types=1);

namespace Base\Form\Element;

use Base\Validator\BrowserCsrf;
use Laminas\Validator\Csrf as CsrfValidator;

final class Csrf extends \Laminas\Form\Element\Csrf
{
    public function getCsrfValidator(): CsrfValidator
    {
        return $this->csrfValidator ??= new BrowserCsrf(
            $this->getCsrfValidatorOptions() + ['name' => $this->getName()]
        );
    }
}
