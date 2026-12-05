<?php
namespace Base\Cache;


class Cache extends \Base\Logic\AbstractLogic
{
    protected $cachePrefix;
    
    public function getCachePrefix()
    {
        return $this->cachePrefix;
    }

    public function setCachePrefix($cachePrefix): void
    {
        $this->cachePrefix = $cachePrefix;
    }
    
    public function setItem($name, $value)
    {
        $storage = $this->getStorage();
        
        $storage->addItem($name, $value);
    }
    
    public function getItem($name)
    {
        $storage = $this->getStorage();
        
        return $storage->getItem($name);
    }
    
    public function hasItem($name)
    {
        $item = $this->getItem($name);
        
        return !empty($item);
    }
    
    protected function getStorage()
    {
        return \Base\Cache\StorageProvider::get($this->getServiceManager());
    }
}
