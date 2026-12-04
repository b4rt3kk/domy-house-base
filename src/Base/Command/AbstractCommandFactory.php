<?php

namespace Base\Command;

use Psr\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;

class AbstractCommandFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, $requestedName): bool
    {
        $return = false;

        if (class_exists($requestedName)) {
            $return = in_array(CommandInterface::class, class_implements($requestedName));
        }

        return $return;
    }

    /**
     * @param ContainerInterface $container
     * @param type $requestedName
     * @param array $options
     * @return \Base\Command\Command
     */
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null): object
    {
        $command = new $requestedName();
        /* @var $logic \Base\Command\Command */
        $command->setServiceManager($container);
        
        return $command;
    }
}
