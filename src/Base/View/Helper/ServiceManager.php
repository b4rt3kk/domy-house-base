<?php
namespace Base\View\Helper;

class ServiceManager
{
    use \Base\Traits\ServiceManagerTrait;
    
    public function __invoke(): self
    {
        return $this;
    }

    public function get($name)
    {
        $serviceManager = $this->getServiceManager();
        
        return $serviceManager->get($name);
    }
}
