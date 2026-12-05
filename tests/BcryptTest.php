<?php

declare(strict_types=1);

use Base\Services\Auth\Bcrypt;
use PHPUnit\Framework\TestCase;

final class BcryptTest extends TestCase
{
    public function testExistingAndNewPasswordHashesRemainInteroperable(): void
    {
        $passwords = new Bcrypt();
        $previous = password_hash('existing password', PASSWORD_BCRYPT, ['cost' => 4]);
        self::assertTrue($passwords->verify('existing password', $previous));
        self::assertFalse($passwords->verify('different password', $previous));
        self::assertFalse($passwords->verify('missing hash', null));
        $new = $passwords->create('new password');
        self::assertSame('2y', password_get_info($new)['algo']);
        self::assertSame(10, password_get_info($new)['options']['cost']);
        self::assertTrue(password_verify('new password', $new));
    }
}
