<?php
/**
 * Klasa jest abstrakcyjna, tak by użytkownik miał możliwość konfiguracji niektórych parametrów adaptera,
 * które mogą się różnić w zależności od aplikacji.
 * Przykładowo:
 * - nazwa modelu (warunek konieczny)
 * - nazwy kolumn
 * - warunki wyszukiwania wiersza użytkownika
 */
namespace Base\Services\Auth;

use Psr\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Base\Session\BrowserSession;

abstract class AuthenticationServiceFactory implements FactoryInterface
{
    /**
     * @param ContainerInterface $container
     * @param string $requestedName
     * @param array $options
     * @return AuthenticationService
     */
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null): object
    {
        $session = $container->get(BrowserSession::class);
        $authStorage = new BrowserIdentityStorage($session->bag('Laminas_Auth'));
        $authAdapter = new AuthAdapter();
        /* @var $authAdapter AuthAdapter */
        $authAdapter->setServiceManager($container);
        
        return new AuthenticationService($authStorage, $authAdapter);
    }
}
