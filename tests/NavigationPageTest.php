<?php

declare(strict_types=1);

namespace BaseTest;

use Base\Navigation\Navigation;
use Base\Navigation\Page\Mvc;
use Base\ServiceManager as BaseContainer;
use Laminas\Router\Http\Literal;
use Laminas\Router\Http\TreeRouteStack;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class NavigationPageTest extends TestCase
{
    protected function setUp(): void
    {
        $this->singleton = new ReflectionProperty(BaseContainer::class, 'instance');
        $this->previous = $this->singleton->getValue();
        $this->singleton->setValue(null, null);
    }

    private ReflectionProperty $singleton;
    private mixed $previous;

    protected function tearDown(): void
    {
        $this->singleton->setValue(null, $this->previous);
    }

    public function testExplicitlyResolvedHrefDoesNotRequireClassicMvc(): void
    {
        $page = new Mvc(['route'=>'routing','action'=>'additem','resolvedHref'=>'/routing/additem']);
        self::assertSame('/routing/additem', $page->getHref());
    }

    public function testBuildingAndReadingMenuDoesNotNeedMvcApplication(): void
    {
        $container = new ServiceManager();
        $page = new Mvc(['serviceManager' => $container, 'route' => 'admin', 'label' => 'Panel']);
        $child = new Mvc(['serviceManager' => $container, 'label' => 'Lista', 'active' => true]);
        $page->addPage($child);
        $menu = new Navigation([$page]);
        self::assertSame([$page], array_values($menu->getPages()));
        self::assertSame([$child], array_values($page->getPages()));
        self::assertSame('Panel', $page->getLabel());
        self::assertTrue($page->isActive(true));
    }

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
