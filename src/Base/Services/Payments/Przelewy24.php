<?php

namespace Base\Services\Payments;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\ResponseInterface;

class Przelewy24 extends AbstractPayment
{
    protected $code = 'przelewy24';
    
    protected $merchantId;
    
    protected $posId;
    
    protected $sessionId;
    
    protected $amount;
    
    protected $currency;
    
    protected $description;
    
    protected $email;
    
    protected $client;
    
    protected $address;
    
    protected $zip;
    
    protected $city;
    
    protected $country;
    
    protected $phone;
    
    protected $language;
    
    protected $method;
    
    protected $urlReturn;
    
    protected $urlStatus;
    
    protected $timeLimit;
    
    protected $channel;
    
    protected $waitForResult;
    
    protected $regulationAccept;
    
    protected $shipping;
    
    protected $transferLabel;
    
    protected $mobileLib;
    
    protected $sdkVersion;
    
    protected $sign;
    
    protected $encoding;
    
    protected $methodRefId;
    
    protected $cart;
    
    protected $additional;
    
    protected $orderId;
    
    protected $originAmount;
    
    protected $methodId;
    
    protected $statement;
    
    public function getMerchantId()
    {
        return $this->merchantId;
    }

    public function getPosId()
    {
        return $this->posId;
    }

    public function getSessionId()
    {
        return (string) $this->sessionId;
    }

    public function getAmount()
    {
        return $this->amount;
    }

    public function getCurrency()
    {
        return $this->currency;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getAddress()
    {
        return $this->address;
    }

    public function getZip()
    {
        return $this->zip;
    }

    public function getCity()
    {
        return $this->city;
    }

    public function getCountry()
    {
        return $this->country;
    }

    public function getPhone()
    {
        return $this->phone;
    }

    public function getLanguage()
    {
        return $this->language;
    }

    public function getMethod()
    {
        return $this->method;
    }

    public function getUrlReturn()
    {
        return $this->urlReturn;
    }

    public function getUrlStatus()
    {
        return $this->urlStatus;
    }

    public function getTimeLimit()
    {
        return $this->timeLimit;
    }

    public function getChannel()
    {
        return $this->channel;
    }

    public function getWaitForResult()
    {
        return $this->waitForResult;
    }

    public function getRegulationAccept()
    {
        return $this->regulationAccept;
    }

    public function getShipping()
    {
        return $this->shipping;
    }

    public function getTransferLabel()
    {
        return $this->transferLabel;
    }

    public function getMobileLib()
    {
        return $this->mobileLib;
    }

    public function getSdkVersion()
    {
        return $this->sdkVersion;
    }

    public function getSign()
    {
        return $this->sign;
    }

    public function getEncoding()
    {
        return $this->encoding;
    }

    public function getMethodRefId()
    {
        return $this->methodRefId;
    }

    public function getCart()
    {
        return $this->cart;
    }

    public function getAdditional()
    {
        return $this->additional;
    }

    public function setMerchantId($merchantId): void
    {
        $this->merchantId = (int) $merchantId;
    }

    public function setPosId($posId): void
    {
        $this->posId = (int) $posId;
    }

    public function setSessionId($sessionId): void
    {
        $this->sessionId = $sessionId;
    }

    public function setAmount($amount): void
    {
        $this->amount = (int) $amount;
    }

    public function setCurrency($currency): void
    {
        $this->currency = $currency;
    }

    public function setDescription($description): void
    {
        $this->description = $description;
    }

    public function setEmail($email): void
    {
        $this->email = $email;
    }

    public function setAddress($address): void
    {
        $this->address = $address;
    }

    public function setZip($zip): void
    {
        $this->zip = $zip;
    }

    public function setCity($city): void
    {
        $this->city = $city;
    }

    public function setCountry($country): void
    {
        $this->country = $country;
    }

    public function setPhone($phone): void
    {
        $this->phone = $phone;
    }

    public function setLanguage($language): void
    {
        $this->language = $language;
    }

    public function setMethod($method): void
    {
        $this->method = (int) $method;
    }

    public function setUrlReturn($urlReturn): void
    {
        $this->urlReturn = $urlReturn;
    }

    public function setUrlStatus($urlStatus): void
    {
        $this->urlStatus = $urlStatus;
    }

    public function setTimeLimit($timeLimit): void
    {
        $this->timeLimit = (int) $timeLimit;
    }

    public function setChannel($channel): void
    {
        $this->channel = (int) $channel;
    }

    public function setWaitForResult($waitForResult): void
    {
        $this->waitForResult = !empty($waitForResult);
    }

    public function setRegulationAccept($regulationAccept): void
    {
        $this->regulationAccept = !empty($regulationAccept);
    }

    public function setShipping($shipping): void
    {
        $this->shipping = (int) $shipping;
    }

    public function setTransferLabel($transferLabel): void
    {
        $this->transferLabel = $transferLabel;
    }

    public function setMobileLib($mobileLib): void
    {
        $this->mobileLib = (int) $mobileLib;
    }

    public function setSdkVersion($sdkVersion): void
    {
        $this->sdkVersion = $sdkVersion;
    }

    public function setSign($sign): void
    {
        $this->sign = $sign;
    }

    public function setEncoding($encoding): void
    {
        $this->encoding = $encoding;
    }

    public function setMethodRefId($methodRefId): void
    {
        $this->methodRefId = $methodRefId;
    }

    public function setCart($cart): void
    {
        $this->cart = $cart;
    }

    public function setAdditional($additional): void
    {
        $this->additional = $additional;
    }
    
    public function getOrderId()
    {
        return $this->orderId;
    }

    public function setOrderId($orderId): void
    {
        $this->orderId = $orderId;
    }
    
    public function getOriginAmount()
    {
        return $this->originAmount;
    }

    public function getMethodId()
    {
        return $this->methodId;
    }

    public function getStatement()
    {
        return $this->statement;
    }

    public function setOriginAmount($originAmount): void
    {
        $this->originAmount = $originAmount;
    }

    public function setMethodId($methodId): void
    {
        $this->methodId = $methodId;
    }

    public function setStatement($statement): void
    {
        $this->statement = $statement;
    }

    /**
     * Pobierz url do dokonania płatności w serwisie przelewy24
     * @return string
     * @throws \Exception
     */
    public function getCheckoutPaymentUrl()
    {
        $response = $this->transactionRegister();
        
        $token = $response->data->token;
        
        if (empty($token)) {
            throw new \Exception("Nie udało się pobrać tokenu dla transakcji");
        }
        
        $targetUrl = trim($this->getConfigValue('target_url'), '/');
        
        $url = $targetUrl . '/trnRequest/' . $token;
        
        return $url;
    }
        
    /**
     * Zarejestruj nową transakcję
     * @return \stdClass
     * @throws \Exception
     */
    public function transactionRegister()
    {
        $params = [
            "merchantId",
            "posId",
            "sessionId",
            "amount",
            "currency",
            "description",
            "email",
            "client",
            "address",
            "zip",
            "city",
            "country",
            "phone",
            "language",
            "method",
            "urlReturn",
            "urlStatus",
            "timeLimit",
            "channel",
            "waitForResult",
            "regulationAccept",
            "shipping",
            "transferLabel",
            "mobileLib",
            "sdkVersion",
            "sign",
            "encoding",
            "methodRefId",
            "cart",
            "additional",
        ];
        
        $input = new Przelewy24\TransactionRegister();
        $input->setData($this->getParamsData($params));
        $input->setSign($input->getSignString(trim($this->getConfigValue('crc'))));
        
        $response = $this->request('POST', '/transaction/register', $input->getDataObject());
        $body = $this->decodeResponse($response);

        if (!empty($body->error)) {
            if ($this->getIsSandbox()) {
                throw new \Exception(sprintf("Wystąpił błąd płatności: %s", $body->error));
            }
            
            throw new \Exception("Wystąpił błąd płatności");
        }
        
        return $body;
    }
    
    /**
     * Zweryfikuj transakcję
     * @return \stdClass
     * @throws \Exception
     */
    public function transactionVerify()
    {
        $params = [
            'merchantId',
            'posId',
            'sessionId',
            'amount',
            'currency',
            'orderId',
            'sign',
        ];
        
        $input = new Przelewy24\TransactionVerify();
        $input->setData($this->getParamsData($params));
        $input->setSign($input->getSignString(trim($this->getConfigValue('crc'))));
        
        return $this->decodeResponse($this->request('PUT', '/transaction/verify', $input->getDataObject()));
    }
    
    /**
     * Metoda sprawdzająca poprawności autoryzacji
     * @return \stdClass
     * @throws Exception
     */
    public function testAccess()
    {
        return $this->decodeResponse($this->request('GET', '/testAccess'));
    }

    public function transactionStatus(string $sessionId): ResponseInterface
    {
        return $this->request('GET', '/transaction/by/sessionId/' . rawurlencode($sessionId));
    }

    public function verifyNotification(array $data, string $sessionId, int $amount): void
    {
        $fields = [];
        foreach (['merchantId', 'posId', 'sessionId', 'amount', 'originAmount', 'currency', 'orderId', 'methodId', 'statement', 'sign'] as $name) {
            if (!isset($data[$name]) || !is_scalar($data[$name])) {
                throw new \DomainException('Invalid payment notification');
            }
            $fields[$name] = $data[$name];
        }
        $notification = new Przelewy24\Notify();
        $notification->setData($fields);
        $crc = trim((string) $this->getConfigValue('crc'));
        if ($crc === '' || !is_string($notification->getSign()) || !$notification->validateSign($crc)
            || $notification->getSessionId() !== $sessionId || $notification->getAmount() !== $amount
            || $notification->getCurrency() !== $this->getCurrency()
            || $notification->getMerchantId() !== (int) $this->getMerchantId()
            || $notification->getPosId() !== (int) $this->getPosId()
            || !is_int($notification->getOrderId()) || $notification->getOrderId() <= 0) {
            throw new \DomainException('Payment notification does not match the order');
        }
        $this->setOrderId($notification->getOrderId());
        $this->setAmount($amount);
        $this->setSessionId($sessionId);
    }

    /**
     * Odbierz dane transakcji
     * @return \Base\Services\Payments\Przelewy24\Notify
     */
    public function getNotify()
    {
        $params = [
            "merchantId",
            "posId",
            "sessionId",
            "amount",
            "originAmount",
            "currency",
            "orderId",
            "methodId",
            "statement",
            "sign",
        ];
        
        $input = new Przelewy24\Notify();
        $input->setData($this->getParamsData($params));
        
        if (!$input->validateSign(trim($this->getConfigValue('crc')))) {
            throw new \Exception("Nieprawidłowa suma kontrolna");
        }
        
        return $input;
    }
    
    public function isLandingPagePaymentSuccess($params)
    {
        ;
    }
    
    public function updatePaymentData()
    {
        ;
    }
    
    public function afterConfirmationDataRecieved()
    {
        ;
    }
    
    protected function getHttpClient(): ClientInterface
    {
        return new Client(['timeout' => 15]);
    }

    private function request(string $method, string $path, ?object $payload = null): ResponseInterface
    {
        $target = rtrim((string) $this->getConfigValue('target_url'), '/');
        $url = parse_url($target);
        if (!$url || ($url['scheme'] ?? '') !== 'https' || empty($url['host'])
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) {
            throw new \RuntimeException('Invalid payment provider configuration');
        }
        $headers = ['Authorization' => 'Basic ' . base64_encode($this->getConfigValue('merchant_id') . ':' . $this->getConfigValue('secret_id'))];
        $body = null;
        if ($payload !== null) {
            $headers['Content-Type'] = 'application/json';
            $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        try {
            return $this->getHttpClient()->sendRequest(new Request($method, $target . '/api/v1' . $path, $headers, $body));
        } catch (ClientExceptionInterface) {
            throw new \RuntimeException('Payment provider connection failed');
        }
    }

    private function decodeResponse(ResponseInterface $response): object
    {
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new \RuntimeException('Payment provider returned HTTP ' . $response->getStatusCode());
        }
        $data = json_decode((string) $response->getBody(), false, 512, JSON_THROW_ON_ERROR);
        if (!is_object($data)) {
            throw new \UnexpectedValueException('Invalid payment provider response');
        }
        return $data;
    }

    /** @deprecated Use testAccess(). */
    public function rawTestAccess()
    {
        return $this->testAccess();
    }

    /** @deprecated Use transactionVerify(). */
    public function rawCurlTransactionVerify()
    {
        return $this->transactionVerify();
    }
}
