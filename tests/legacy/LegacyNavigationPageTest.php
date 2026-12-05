<?php
declare(strict_types=1);

use Base\Navigation\Page\Mvc;
use Laminas\Router\Http\Literal;
use Laminas\Router\Http\TreeRouteStack;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;

final class LegacyNavigationPageTest extends TestCase
{
    public function testExistingMvcRouterStillAssemblesLinks(): void
    {
        $router = new TreeRouteStack();
        $router->addRoute('admin', ['type' => Literal::class, 'options' => ['route' => '/admin']]);
        $application = new class ($router) {
            public function __construct(private TreeRouteStack $router) {}
            public function getMvcEvent(): self { return $this; }
            public function getRouter(): TreeRouteStack { return $this->router; }
        };
        $services = new ServiceManager(['services' => ['Application' => $application]]);
        $page = new Mvc(['serviceManager' => $services, 'route' => 'admin']);
        self::assertSame($router, $page->getRouter());
        self::assertSame('/admin', $page->getHref());
    }
}
