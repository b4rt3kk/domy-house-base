<?php
namespace Base\Services\Rbac;

use Laminas\Permissions\Rbac\Rbac;

class RbacAssertionManager extends AbstractRbacAssertionManager
{ 
    public function assert(Rbac $rbac, $permission, $params = [])
    {
        $permissionParams = $this->getPermissionParams($permission);
        $authenticationService = $this->getServiceManager()->get(\Base\Services\Auth\AuthenticationService::class);
        /* @var $authenticationService \Base\Services\Auth\AuthenticationService */
        $identity = $authenticationService->getIdentity();
        
        $isGranted = false;
        
        switch ($permissionParams['mode']) {
            case self::MODE_ALL:
                $isGranted = true;
                break;
            case self::MODE_OWN:
                $creator = $params[$this->getCreatorIdName()] ?? null;
                $isGranted = isset($identity->id, $creator) && $creator == $identity->id;
                break;
            default:
                $callable = $this->getCallable($permissionParams['mode']);
                
                if (is_callable($callable)) {
                    $isGranted = $callable($this, $rbac, $permission, $params);
                }
                break;
        }
        
        return $isGranted;
    }
}
