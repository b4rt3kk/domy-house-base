<?php

declare(strict_types=1);

use Base\Services\Auth\{AccountReader, AuthAdapter, Result};
use Base\Services\Auth\OAuth\Google\AuthAdapter as GoogleAdapter;
use PHPUnit\Framework\TestCase;

final class AccountReaderTest extends TestCase
{
    public function testCredentialReaderUsesConfiguredFiltersBeforePasswordChecks(): void
    {
        $account = (object) ['id' => 17, 'password' => password_hash('correct', PASSWORD_BCRYPT, ['cost' => 4]), 'is_virtual' => false];
        $reader = $this->createMock(AccountReader::class);
        $reader->expects(self::exactly(2))->method('byLogin')->with('reader@example.test', 'login', ['NOT ghost'])->willReturn($account);
        $reader->expects(self::exactly(2))->method('byId')->with(17)->willReturn($account);
        $adapter = new AuthAdapter();
        $adapter->setRowPreConditions(['NOT ghost']);
        $adapter->setAccountReader($reader);
        $adapter->setLogin('reader@example.test');
        $adapter->setPassword('correct');
        self::assertSame($account, $adapter->authenticate()->getIdentity());
        $account->is_virtual = true;
        self::assertSame(Result::FAILURE_CREDENTIAL_INVALID, $adapter->authenticate()->getCode());
        $google = new GoogleAdapter();
        $google->setAccountReader($adapter->getAccountReader());
        self::assertSame($reader, $google->getAccountReader());
    }
}
