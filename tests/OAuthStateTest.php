<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/src/Base/Services/Auth/OAuth/Google/AuthAdapter.php';

final class OAuthStateTest extends TestCase
{
    private function adapter(object $storage, object $client)
    {
        return new class($storage, $client) extends Base\Services\Auth\OAuth\Google\AuthAdapter {
            public function __construct(private object $storage, private object $client) {}
            protected function getStorageContainer() { return $this->storage; }
            protected function getClient() { return $this->client; }
            public function callEvent($event) {}
        };
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testNewGoogleAttemptInheritsConfigurationWithoutAccountOrCredentials(): void
    {
        $password = $this->createPartialMock(\Base\Services\Auth\AuthAdapter::class, ['getServiceManager', 'getUserRow']);
        $password->method('getUserRow')->willReturn((object) ['id' => 7]);
        $password->setLogin('fixture@example.test');
        $password->setPassword('fixture');
        $password->setStorageContainerName('existing_browser_bag');
        $password->setOptions(['g_oauth_client_id' => 'browser-client']);
        $reader = $this->createMock(\Base\Services\Auth\AccountReader::class);
        $reader->expects(self::never())->method('byId');
        $password->setAccountReader($reader);
        $auth = new \Base\Services\Auth\AuthenticationService(new \Base\Services\Auth\IdentityStorage(), $password);
        $container = new \Laminas\ServiceManager\ServiceManager(['services' => [
            \Base\Services\Auth\AuthenticationService::class => $auth,
        ]]);
        $password->method('getServiceManager')->willReturn($container);
        $manager = $this->createPartialMock(\Base\Services\Auth\AuthManager::class, ['getServiceManager']);
        $manager->method('getServiceManager')->willReturn($container);
        $provider = $manager->getOAuthAdapter($manager::OUATH_GOOGLE);
        self::assertSame($reader, $provider->getAccountReader());
        self::assertSame('browser-client', $provider->getGOauthClientId());
        self::assertSame('existing_browser_bag', $provider->getStorageContainerName());
        self::assertNull($provider->getLogin());
        self::assertNull($provider->getPassword());
        self::assertNull($provider->getUserRow());
    }

    public function testStateIsRandomSessionBoundExpiringAndConsumedBeforeExchange(): void
    {
        $storage = new stdClass();
        $client = new class {
            public int $calls = 0;
            public function getAuthorizationUrl($options) { return 'https://example.test/?' . http_build_query($options); }
            public function getAccessToken($grant, $options) { ++$this->calls; throw new RuntimeException('fixture exchange'); }
        };
        $adapter = $this->adapter($storage, $client);
        $adapter->setCode('fixture-code');
        parse_str(parse_url($adapter->getOAuthUrl(), PHP_URL_QUERY), $first);
        parse_str(parse_url($adapter->getOAuthUrl(), PHP_URL_QUERY), $second);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first['state']);
        self::assertNotSame($first['state'], $second['state']);
        foreach ([null, '', 'wrong', str_repeat('a', 64)] as $state) {
            $adapter->setState($state);
            self::assertFalse($adapter->authenticate()->isValid());
        }
        $foreign = $this->adapter(new stdClass(), $client);
        $foreign->setCode('fixture-code'); $foreign->setState($first['state']);
        self::assertFalse($foreign->authenticate()->isValid());
        $storage->oauthStates[hash('sha256', $second['state'])]['expires'] = time() - 1;
        $adapter->setState($second['state']);
        self::assertFalse($adapter->authenticate()->isValid());
        self::assertSame(0, $client->calls);
        $adapter->setState($first['state']);
        try { $adapter->authenticate(); self::fail('Exchange should run'); }
        catch (RuntimeException $exception) { self::assertSame('fixture exchange', $exception->getMessage()); }
        self::assertSame(1, $client->calls);
        self::assertFalse($adapter->authenticate()->isValid());
        self::assertSame(1, $client->calls);
    }

    public function testCallbackCannotUseCachedTokenOrSwitchClientContext(): void
    {
        $storage = (object) ['token' => 'fixture-old-token'];
        $client = new class {
            public function getAuthorizationUrl($options) { return 'https://example.test/?' . http_build_query($options); }
        };
        $adapter = $this->adapter($storage, $client);
        self::assertFalse($adapter->authenticate()->isValid());
        self::assertFalse(isset($storage->token));
        parse_str(parse_url($adapter->getOAuthUrl(), PHP_URL_QUERY), $query);
        $adapter->setState($query['state']); $adapter->setCode('fixture');
        $adapter->setGOauthClientId('another-client');
        self::assertFalse($adapter->authenticate()->isValid());
    }

    public function testRealProviderKeepsTrustedCallbackAndRequestedScopes(): void
    {
        $storage = new stdClass();
        $adapter = new class($storage) extends Base\Services\Auth\OAuth\Google\AuthAdapter {
            public function __construct(private object $storage) {}
            protected function getStorageContainer() { return $this->storage; }
        };
        $adapter->setGOauthClientId('fixture');
        $adapter->setGOauthRedirectUri('https://example.test/auth/oauth/1');
        parse_str(parse_url($adapter->getOAuthUrl(), PHP_URL_QUERY), $query);
        self::assertSame('https://example.test/auth/oauth/1', $query['redirect_uri']);
        self::assertNotEmpty($query['state']);
        self::assertStringContainsString('email', $query['scope']);
        self::assertStringContainsString('profile', $query['scope']);
    }

    public function testRealProviderExchangesCodeAndLoadsIdentityOnceWithoutNetwork(): void
    {
        $history = [];
        $mock = new \GuzzleHttp\Handler\MockHandler([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'],
                '{"access_token":"synthetic-token","token_type":"Bearer","expires_in":3600}'),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'],
                '{"sub":"google-fixture","email":"fixture@example.test","email_verified":true}'),
        ]);
        $stack = \GuzzleHttp\HandlerStack::create($mock);
        $stack->push(\GuzzleHttp\Middleware::history($history));
        $client = new \League\OAuth2\Client\Provider\Google([
            'clientId' => 'fixture', 'clientSecret' => 'synthetic',
            'redirectUri' => 'https://example.test/auth/oauth/1',
        ], ['httpClient' => new \GuzzleHttp\Client(['handler' => $stack])]);
        $model = $this->createMock(\Base\Db\Table\AbstractModel::class);
        $model->method('getEntity')->willReturn($this->getMockForAbstractClass(\Base\Db\Table\AbstractEntity::class));
        $model->expects(self::never())->method('update');
        $storage = new \stdClass();
        $adapter = new class($storage, $client, $model) extends \Base\Services\Auth\OAuth\Google\AuthAdapter {
            public function __construct(private object $storage, private object $client, private object $model) {}
            protected function getStorageContainer() { return $this->storage; }
            protected function getClient() { return $this->client; }
            protected function getUserByLoginRow($login) {
                if ($login !== 'fixture@example.test') throw new \RuntimeException('Unexpected identity');
                return (object) ['id' => 7, 'id_oauth_provider' => 1, 'oauth_uid' => 'google-fixture', 'is_virtual' => false];
            }
            public function getModel() { return $this->model; }
            public function setUserRow($row) { $this->userRow = $row; }
            public function callEvent($event) {}
        };
        $adapter->setProviderId(1);
        parse_str(parse_url($adapter->getOAuthUrl(), PHP_URL_QUERY), $query);
        $adapter->setState($query['state']);
        $adapter->setCode('synthetic-code');
        self::assertTrue($adapter->authenticate()->isValid());
        self::assertSame('synthetic-token', $storage->token);
        self::assertCount(2, $history);
        parse_str((string) $history[0]['request']->getBody(), $exchange);
        self::assertSame('synthetic-code', $exchange['code']);
        self::assertSame('https://example.test/auth/oauth/1', $exchange['redirect_uri']);
        self::assertSame('Bearer synthetic-token', $history[1]['request']->getHeaderLine('Authorization'));
        self::assertFalse($adapter->authenticate()->isValid());
        self::assertCount(2, $history);
    }
}
