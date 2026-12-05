<?php

declare(strict_types=1);

use Base\Services\Auth\AccountWriter;
use Base\Services\Auth\AuthAdapter;
use Base\Services\Auth\OAuth\Google\AuthAdapter as GoogleAdapter;
use PHPUnit\Framework\TestCase;

final class AccountRegistrationTest extends TestCase
{
    public function testGoogleRegistrationRunsCallbacksOnOppositeSidesOfCommit(): void
    {
        $writer = new class implements AccountWriter {
            public bool $committed = false;
            public function byLogin(string $login, string $column, array $conditions): ?object { return null; }
            public function byId(int $id): ?object { return (object) ['id' => $id]; }
            public function register(array $values, callable $registered): object
            {
                TestCase::assertSame('provider-subject', $values['oauth_uid']);
                TestCase::assertSame(1, $values['id_oauth_provider']);
                $account = $this->byId(7);
                $registered($account);
                $this->committed = true;
                return $account;
            }
        };
        $adapter = new GoogleAdapter();
        $adapter->setAccountReader($writer);
        $adapter->setLogin('user@example.test');
        $adapter->setProviderId(1);
        $adapter->setUid('provider-subject');
        $events = [];
        foreach ([AuthAdapter::EVENT_REGISTER_SUCCESS, AuthAdapter::EVENT_LOGIN_SUCCESS] as $event) {
            $adapter->addCallable($event, static function ($adapter) use ($event, $writer, &$events) {
                $events[] = [$event, $writer->committed, $adapter->getUserRow()->id];
            });
        }
        self::assertTrue($adapter->register()->isValid());
        self::assertSame([[AuthAdapter::EVENT_REGISTER_SUCCESS, false, 7], [AuthAdapter::EVENT_LOGIN_SUCCESS, true, 7]], $events);
    }
}
