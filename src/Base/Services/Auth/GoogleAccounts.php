<?php
declare(strict_types=1);

namespace Base\Services\Auth;

interface GoogleAccounts extends AccountWriter
{
    /** Return the linked account, or null if a verified address is available for registration. */
    public function resolveGoogle(int $provider, string $subject, string $email, bool $verified, bool $authoritative): ?object;
}
