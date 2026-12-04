<?php

namespace Base\Services\Auth\OAuth\Google;

class AuthAdapter extends \Base\Services\Auth\OAuth\AbstractOAuth
{
    protected $GOauthApplicationName;
    
    protected $GOauthClientId;
    
    protected $GOauthClientSecret;
    
    protected $GOauthRedirectUri;
    
    protected $uid;
    
    protected $code;
    
    protected $scope;
    
    protected $token;
    protected $state;

    public function setState($state): void
    {
        $this->state = $state;
    }

    private function stateContext(): string
    {
        return hash('sha256', (string) $this->getGOauthClientId() . "\0" . (string) $this->getGOauthRedirectUri());
    }

    protected function consumeState(): bool
    {
        $storage = $this->getStorageContainer();
        $states = (array) ($storage->oauthStates ?? []);
        if (!is_string($this->state) || !preg_match('/^[a-f0-9]{64}$/D', $this->state)) {
            return false;
        }
        $key = hash('sha256', $this->state);
        $entry = $states[$key] ?? null;
        unset($states[$key]);
        $storage->oauthStates = $states;
        return is_array($entry) && ($entry['expires'] ?? 0) > time()
            && hash_equals($this->stateContext(), (string) ($entry['context'] ?? ''));
    }

    
    public function getGOauthClientId()
    {
        return $this->GOauthClientId;
    }

    public function getGOauthClientSecret()
    {
        return $this->GOauthClientSecret;
    }

    public function setGOauthClientId($GOauthClientId)
    {
        $this->GOauthClientId = $GOauthClientId;
    }

    public function setGOauthClientSecret($GOauthClientSecret)
    {
        $this->GOauthClientSecret = $GOauthClientSecret;
    }
    
    public function getGOauthApplicationName()
    {
        return $this->GOauthApplicationName;
    }

    public function getGOauthRedirectUri()
    {
        return $this->GOauthRedirectUri;
    }

    public function setGOauthApplicationName($GOauthApplicationName)
    {
        $this->GOauthApplicationName = $GOauthApplicationName;
    }

    public function setGOauthRedirectUri($GOauthRedirectUri)
    {
        $this->GOauthRedirectUri = $GOauthRedirectUri;
    }
    
    public function getCode()
    {
        return $this->code;
    }

    public function getScope()
    {
        return $this->scope;
    }

    public function setCode($code)
    {
        $this->code = $code;
    }

    public function setScope($scope)
    {
        $this->scope = $scope;
    }
    
    public function getToken()
    {
        return $this->token;
    }

    public function setToken($token)
    {
        $this->token = $token;
    }
    
    public function getUid()
    {
        return $this->uid;
    }

    public function setUid($uid)
    {
        $this->uid = $uid;
    }

    public function authenticate()
    {
        $code = $this->getCode();
        $storageContainer = $this->getStorageContainer();
        // Never authenticate a callback from a cached provider token.
        unset($storageContainer->token);
        $validState = $this->consumeState();
        if (!is_string($code) || $code === '' || !$validState) {
            $this->callEvent(self::EVENT_LOGIN_FAILED);
            return new \Base\Services\Auth\Result(\Base\Services\Auth\Result::FAILURE, null, ['Invalid OAuth response']);
        }
        $client = $this->getClient();
        $token = $client->getAccessToken('authorization_code', ['code' => $code]);
        $owner = $this->getUserInfo($client, $token);
        if ((int) $this->getProviderId() < 1 || !is_string($owner->id ?? null) || $owner->id === '' || strlen($owner->id) > 255) {
            return $this->invalidAccount();
        }

        $accounts = $this->getAccountReader();
        $email = is_string($owner->email ?? null) ? $owner->email : '';
        $verified = ($owner->verified ?? false) === true && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $domain = $owner->hostedDomain ?? '';
        $authoritative = $verified && (str_ends_with(strtolower($email), '@gmail.com')
            || (is_string($domain) && trim($domain) !== ''));
        if ($accounts instanceof \Base\Services\Auth\GoogleAccounts) {
            $row = $accounts->resolveGoogle((int) $this->getProviderId(), $owner->id, $email, $verified, $authoritative);
        } else {
            // Older consumers without an atomic link store may only use an established binding.
            $row = $email === '' ? null : $this->getUserByLoginRow($email);
            if (!$row || (string) $row->{$this->getProviderColumnName()} !== (string) $this->getProviderId()
                || (string) $row->{$this->getUidColumnName()} !== $owner->id) {
                return $this->invalidAccount();
            }
        }

        if ($row === null) {
            if (!$verified) {
                return $this->invalidAccount();
            }
            $this->setLogin($email);
            $this->setUid($owner->id);
            $result = $this->register();
        } else {
            if ($row->{$this->getIsVirtualColumnName()}) {
                return $this->invalidAccount();
            }
            foreach ($this->getRowPostConditions() as $condition) {
                foreach ($condition['condition'] as $column => $value) {
                    if ($row->{$column} !== $value) {
                        return $this->invalidAccount();
                    }
                }
            }
            $this->setUserRow($row);
            $this->callEvent(self::EVENT_LOGIN_SUCCESS);
            $result = new \Base\Services\Auth\Result(\Base\Services\Auth\Result::SUCCESS, $row, ['Authenticated successfully']);
        }
        $storageContainer->token = $token->getToken();
        return $result;
    }

    private function invalidAccount(): \Base\Services\Auth\Result
    {
        $this->callEvent(self::EVENT_LOGIN_FAILED);
        return new \Base\Services\Auth\Result(\Base\Services\Auth\Result::FAILURE, null, ['Invalid credentials']);
    }

    public function register()
    {
        $loginColumn = $this->getLoginColumnName();
        
        $login = $this->getLogin();
        
        if (empty($login)) {
            throw new \Exception('Login cannot be empty');
        }
        
        $rowUser = $this->getUserByLoginRow($login);
        
        if (!empty($rowUser)) {
            throw new \Exception('User already exists');
        }
        
        $data = array_merge($this->getAdditionalData(), [
            $loginColumn => $login,
            $this->getProviderColumnName() => $this->getProviderId(),
            $this->getUidColumnName() => $this->getUid(),
            'register_ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
        
        $row = $this->persistRegistration($data);
        $this->callEvent(self::EVENT_LOGIN_SUCCESS);
        return new \Base\Services\Auth\Result(\Base\Services\Auth\Result::SUCCESS, $row, ['Authenticated successfully']);
    }
    
    public function logout()
    {
        $token = $this->getStorageContainer()->token ?? null;
        if (is_array($token)) $token = $token['access_token'] ?? null;
        try {
            if (is_string($token) && $token !== '') {
                $this->getClient()->getHttpClient()->post('https://oauth2.googleapis.com/revoke', [
                    'form_params' => ['token' => $token], 'timeout' => 10,
                ]);
            }
        } finally {
            $this->clearStorageCondainerData();
        }
    }
    
    public function getOAuthUrl()
    {
        $gClient = $this->getClient();
        $storage = $this->getStorageContainer();
        $states = array_filter((array) ($storage->oauthStates ?? []), static function ($entry) {
            return is_array($entry) && ($entry['expires'] ?? 0) > time();
        });
        // Bound session growth while allowing independent login tabs.
        $states = array_slice($states, -4, null, true);
        $state = bin2hex(random_bytes(32));
        $states[hash('sha256', $state)] = ['expires' => time() + 600, 'context' => $this->stateContext()];
        $storage->oauthStates = $states;
        return $gClient->getAuthorizationUrl(['state' => $state]);
    }
    
    /** One Composer-managed OAuth provider; no second Google SDK autoloader. */
    protected function getClient()
    {
        return new \League\OAuth2\Client\Provider\Google([
            'clientId' => $this->getGOauthClientId(),
            'clientSecret' => $this->getGOauthClientSecret(),
            'redirectUri' => $this->getGOauthRedirectUri(),
        ]);
    }

    protected function getUserInfo($client, $token)
    {
        $owner = $client->getResourceOwner($token);
        $claims = $owner->toArray();
        return (object) ['id' => $claims['sub'] ?? null, 'email' => $claims['email'] ?? null,
            'verified' => $claims['email_verified'] ?? false, 'hostedDomain' => $claims['hd'] ?? null];
    }
}
