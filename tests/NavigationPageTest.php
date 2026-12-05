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

    public function testConsumerPathGeneratorDoesNotRequireClassicMvc(): void
    {
        $generator=new class implements \Base\Navigation\PathGenerator {
            public function __invoke(?string $route,array $params=[],array $options=[]):string
            {
                TestCase::assertSame('routing',$route);
                TestCase::assertSame(['id'=>71,'action'=>'edititem'],$params);
                TestCase::assertSame(['page'=>2],$options['query']);
                TestCase::assertSame('details',$options['fragment']);
                return '/routing/edititem/71?page=2#details';
            }
        };
        $services=new ServiceManager(['services'=>[\Base\Navigation\PathGenerator::class=>$generator]]);
        $page=new Mvc(['serviceManager'=>$services,'route'=>'routing','action'=>'edititem','params'=>['id'=>71],
            'query'=>['page'=>2],'fragment'=>'details']);
        self::assertSame('/routing/edititem/71?page=2#details',$page->getHref());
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
