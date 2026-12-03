<?php

declare(strict_types=1);

use Base\Services\Auth\{AuthAdapter, AuthenticationService, IdentityStorage, Result};
use PHPUnit\Framework\TestCase;

final class AuthenticationServiceTest extends TestCase
{
    public function testAuthenticationReplacesIdentityAndFailedRetryClearsOnlyIdentity(): void
    {
        $values = new ArrayObject(['session' => (object) ['id' => 1], 'other' => 'keep']);
        $user = (object) ['id' => 2];
        $adapter = $this->createMock(AuthAdapter::class);
        $adapter->method('authenticate')->willReturnOnConsecutiveCalls(
            new Result(Result::SUCCESS, $user),
            new Result(Result::FAILURE_CREDENTIAL_INVALID, null, ['Invalid credentials'])
        );
        $service = new AuthenticationService(new IdentityStorage($values), $adapter);
        self::assertSame(1, $service->getIdentity()->id);
        self::assertTrue($service->authenticate()->isValid());
        self::assertSame($user, $values['session']);
        self::assertFalse((new AuthenticationService(new IdentityStorage()))->hasIdentity());
        self::assertSame(['Invalid credentials'], $service->authenticate()->getMessages());
        self::assertFalse($service->hasIdentity());
        self::assertEquals(['other' => 'keep'], $values->getArrayCopy());
    }
}
