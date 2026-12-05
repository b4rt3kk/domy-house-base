<?php
declare(strict_types=1);

use Base\Route\Dynamic\Routes;
use Base\Route\DynamicRoute;
use PHPUnit\Framework\TestCase;

final class LegacyDynamicRouteTest extends TestCase
{
    public function testMvcSingletonSharesRouteContextAndOtherInstancesRemainIndependent(): void
    {
        $routes = Routes::getInstance();
        $adapter = DynamicRoute::getInstance();
        $previous = $routes->getMatchedParameters();
        try {
            $adapter->setAssembledParams(['category' => 'pierwsza']);
            self::assertSame(['category' => 'pierwsza'], $routes->getMatchedParameters());
            $separate = new DynamicRoute();
            $separate->setAssembledParams(['city' => 'druga']);
            $routes->setMatchedParameters(['idRoutingRule' => 7]);
            self::assertSame(['idRoutingRule' => 7], $adapter->getAssembledParams());
            self::assertSame(['city' => 'druga'], $separate->getAssembledParams());
        } finally {
            $routes->setMatchedParameters($previous);
        }
    }
}
