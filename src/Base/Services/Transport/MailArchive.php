<?php

declare(strict_types=1);

namespace Base\Services\Transport;

interface MailArchive
{
    /** Reserve the message before handing it to the transport. */
    public function create(array $fields): int;

    /** Record acceptance using the archive's clock. */
    public function markSent(int $id, string $message): void;
}
