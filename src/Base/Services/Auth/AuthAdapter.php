<?php
namespace Base\Services\Auth;

use Base\Db\Table\AbstractModel;
use Laminas\ServiceManager\ServiceManager;

class AuthAdapter extends AbstractAuthAdapter
{
    public function authenticate()
    {
        $login = $this->getLogin();
        $password = $this->getPassword();
        $passwordColumn = $this->getPasswordColumnName();
        $postConditions = $this->getRowPostConditions();
        
        $rowUser = $this->getUserByLoginRow($login);
        
        if (empty($rowUser)) {
            $result = new Result(Result::FAILURE_IDENTITY_NOT_FOUND, null, ['Invalid credentials']);
            $this->callEvent(self::EVENT_IDENTITY_NOT_FOUND);
            
            return $result;
        }
        
        $this->setUserRow($rowUser);
        $this->callEvent(self::EVENT_IDENTITY_FOUND);
        
        foreach ($postConditions as $condition) {
            foreach ($condition['condition'] as $columnName => $columnValue) {
                if ($rowUser->{$columnName} !== $columnValue) {
                    $result = new Result(Result::FAILURE, null, [$condition['message']]);
                    $this->callEvent(self::EVENT_LOGIN_FAILED);

                    return $result;
                }
            }
        }
        
        if ($rowUser->{$this->getIsVirtualColumnName()}) {
            // Tożsamości systemowe nie mogą logować się interaktywnie.
            $result = new Result(Result::FAILURE_CREDENTIAL_INVALID, null, ['Invalid credentials']);
            $this->callEvent(self::EVENT_LOGIN_FAILED);
            
            return $result;
        }
        
        $crypt = $this->getCrypt();
        
        if ($crypt->verify($password, $rowUser->{$passwordColumn})) {
            $result = new Result(Result::SUCCESS, $rowUser, ['Authenticated successfully']);
            $this->callEvent(self::EVENT_LOGIN_SUCCESS);
            
            return $result;
        }
        
        $result = new Result(Result::FAILURE_CREDENTIAL_INVALID, null, ['Invalid credentials']);
        $this->callEvent(self::EVENT_LOGIN_FAILED);
        
        return $result;
    }
    
    public function register()
    {
        $loginColumn = $this->getLoginColumnName();
        $passwordColumn = $this->getPasswordColumnName();
        $crypt = $this->getCrypt();
        
        $login = $this->getLogin();
        $passwordClean = $this->getPassword();
        
        if (empty($login)) {
            throw new \Exception('Login cannot be empty');
        }
        
        if (empty($passwordClean)) {
            throw new \Exception('Password cannot be empty');
        }
        
        $password = $crypt->create($passwordClean);
        
        $rowUser = $this->getUserByLoginRow($login);
        
        if (!empty($rowUser)) {
            throw new \Exception('User already exists');
        }
        
        $data = array_merge($this->getAdditionalData(), [
            $loginColumn => $login,
            $passwordColumn => $password,
        ]);
        
        $this->persistRegistration($data);
    }
    
    public function logout()
    {
        //diee('logout2');
    }
}
