<?php

declare(strict_types=1);

use Base\Services\Payments\Przelewy24;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;

final class PaymentProviderTest extends TestCase
{
    private function notification(): array
    {
        $message = ['merchantId' => 20, 'posId' => 21, 'sessionId' => 'order-42', 'amount' => 1250,
            'originAmount' => 1250, 'currency' => 'PLN', 'orderId' => 57, 'methodId' => 2, 'statement' => 'Test'];
        $message['sign'] = hash('sha384', json_encode($message + ['crc' => 'test-only'], JSON_THROW_ON_ERROR));
        return $message;
    }

    private function provider(array $responses, array &$history): Przelewy24
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($history));
        $provider = new class(new Client(['handler' => $stack])) extends Przelewy24 {
            public function __construct(private ClientInterface $transport) {}
            protected function getHttpClient(): ClientInterface { return $this->transport; }
        };
        $provider->setConfig(['target_url' => 'https://provider.example', 'merchant_id' => 20, 'pos_id' => 21,
            'secret_id' => 'fixture', 'crc' => 'test-only', 'currency' => 'PLN']);
        return $provider;
    }

    public function testStatusLookupAndVerificationOfTwoIndependentSessions(): void
    {
        $history = [];
        $responses = [];
        foreach ([57, 58] as $id) {
            $responses[] = new Response(200, [], json_encode(['data'=>['status'=>1,'orderId'=>$id,
                'sessionId'=>'session/'.$id,'currency'=>'PLN','amount'=>1250+$id]], JSON_THROW_ON_ERROR));
            $responses[] = new Response(200, [], '{"data":{"status":"success"}}');
        }
        $provider = $this->provider($responses,$history);
        foreach ([57, 58] as $id) {
            $session = 'session/'.$id;
            $result = json_decode((string)$provider->transactionStatus($session)->getBody(),true,512,JSON_THROW_ON_ERROR)['data'];
            self::assertSame($session, $result['sessionId']);
            $provider->setSessionId($session);
            $provider->setOrderId($result['orderId']);
            $provider->setAmount(1250+$id);
            self::assertSame('success', $provider->transactionVerify()->data->status);
            $get = $history[count($history)-2]['request'];
            self::assertSame('GET',$get->getMethod());
            self::assertStringEndsWith('/transaction/by/sessionId/session%2F'.$id,(string)$get->getUri());
            $put = $history[count($history)-1]['request'];
            self::assertSame('PUT',$put->getMethod());
            $body = json_decode((string)$put->getBody(),true,512,JSON_THROW_ON_ERROR);
            self::assertSame([$id,$session,1250+$id,'PLN',20,21],
                array_map(static fn ($field) => $body[$field],['orderId','sessionId','amount','currency','merchantId','posId']));
        }
    }

    public function testVerificationUsesSignedNotificationAndConfiguredTransport(): void
    {
        $history = [];
        $provider = $this->provider([new Response(200, [], '{"data":{"status":"success"}}')], $history);
        $provider->verifyNotification($this->notification(), 'order-42', 1250);
        self::assertSame('success', $provider->transactionVerify()->data->status);
        self::assertCount(1, $history);
        $request = $history[0]['request'];
        self::assertSame('PUT', $request->getMethod());
        self::assertSame('https://provider.example/api/v1/transaction/verify', (string) $request->getUri());
        $body = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(57, $body['orderId']);
        self::assertSame(1250, $body['amount']);
        self::assertSame('order-42', $body['sessionId']);
        self::assertSame(96, strlen($body['sign']));
    }

    /** @dataProvider mismatches */
    public function testNotificationMustMatchTheStoredOrder(string $session, int $amount, bool $validSignature): void
    {
        $history = [];
        $provider = $this->provider([], $history);
        $message = $this->notification();
        if (!$validSignature) {
            $message['sign'] = '';
        }
        try {
            $provider->verifyNotification($message, $session, $amount);
            self::fail('Mismatched notification accepted');
        } catch (DomainException) {
            self::assertNull($provider->getOrderId());
            self::assertSame([], $history);
        }
    }

    public static function mismatches(): array
    {
        return [['other-order', 1250, true], ['order-42', 1300, true], ['order-42', 1250, false]];
    }

    public function testAccessCheckDoesNotFollowRedirects(): void
    {
        $history = [];
        $provider = $this->provider([new Response(302, ['Location' => 'https://other.example/'])], $history);
        try {
            $provider->testAccess();
            self::fail('Redirect accepted by access check');
        } catch (RuntimeException $error) {
            self::assertSame('Payment provider returned HTTP 302', $error->getMessage());
            self::assertCount(1, $history);
            self::assertTrue($history[0]['options']['verify']);
            self::assertFalse($history[0]['options']['allow_redirects']);
        }
    }
}
