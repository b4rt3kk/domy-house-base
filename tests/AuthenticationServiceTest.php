<?php

declare(strict_types=1);

use Base\Services\Auth\{AuthAdapter, AuthenticationService, IdentityStorage, Result};
use PHPUnit\Framework\TestCase;

final class AuthenticationServiceTest extends TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testBrowserLoginRenewsTheSessionBeforeWritingIdentity(): void
    {
        $directory = sys_get_temp_dir() . '/base-session-' . bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        try {
            session_start(['save_handler' => 'files', 'save_path' => $directory, 'use_cookies' => 0]);
            $previous = session_id();
            $_SESSION['return'] = '/admin';
            $_SESSION['Laminas_Auth'] = new ArrayObject();
            $storage = new \Base\Services\Auth\BrowserIdentityStorage($_SESSION['Laminas_Auth']);
            $storage->write((object) ['id' => 7]);
            self::assertNotSame($previous, session_id());
            self::assertFileDoesNotExist($directory . '/sess_' . $previous);
            self::assertSame('/admin', $_SESSION['return']);
            self::assertSame(7, $storage->read()->id);
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            foreach (glob($directory . '/sess_*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function testBrowserStorageRejectsIdentityWhenSessionIsInactive(): void
    {
        $values = new ArrayObject();
        $storage = new \Base\Services\Auth\BrowserIdentityStorage($values);
        try {
            $storage->write((object) ['id' => 7]);
            self::fail('An inactive browser session accepted an identity');
        } catch (RuntimeException $exception) {
            self::assertArrayNotHasKey('session', $values);
        }
    }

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
