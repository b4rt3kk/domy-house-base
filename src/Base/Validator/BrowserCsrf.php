<?php

declare(strict_types=1);

namespace Base\Validator;

use Base\Session\BrowserSession;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\Csrf;

final class BrowserCsrf extends Csrf
{
    public function getSession(): ArrayObject
    {
        return BrowserSession::current()->bag($this->getSessionName());
    }

    /** Persist the validator's token and expiry in the namespace used by existing forms. */
    protected function initCsrfToken()
    {
        $session = $this->getSession();
        if ($this->getTimeout() !== null) {
            BrowserSession::current()->expireAfterSeconds($this->getSessionName(), $this->getTimeout());
        }
        $hash = $this->getHash();
        $tokens = $session->tokenList ?? [];
        $tokens[$this->getTokenIdFromHash($hash)] = $this->getTokenFromHash($hash);
        $session->tokenList = $tokens;
        $session->hash = $hash;
    }
}
