<?php
declare(strict_types=1);

use Base\Route\Dynamic\Routes;
use PHPUnit\Framework\TestCase;

final class DynamicRouteTest extends TestCase
{
    public function testNativeSingletonSharesRouteContextAndOtherInstancesRemainIndependent():void
    {
        $routes=Routes::getInstance();$previous=$routes->getMatchedParameters();
        try {
            $routes->setMatchedParameters(['category'=>'pierwsza']);
            self::assertSame(['category'=>'pierwsza'],Routes::getInstance()->getMatchedParameters());
            $separate=new Routes();$separate->setMatchedParameters(['city'=>'druga']);
            $routes->setMatchedParameters(['idRoutingRule'=>7]);
            self::assertSame(['idRoutingRule'=>7],Routes::getInstance()->getMatchedParameters());
            self::assertSame(['city'=>'druga'],$separate->getMatchedParameters());
        } finally {$routes->setMatchedParameters($previous);}
    }
}
