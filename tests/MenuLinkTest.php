<?php

declare(strict_types=1);

namespace BaseTest;

use Base\Navigation\MenuLink;
use PHPUnit\Framework\TestCase;

final class MenuLinkTest extends TestCase
{
    public function testPresentationAttributesKeepOnlyTextValues(): void
    {
        self::assertSame(['title' => 'Świat & okolice', 'aria-label' => 'Menu'], MenuLink::presentationAttributes(
            'aria-label="Menu" title="Świat &amp; okolice" class="other" href="/other" data-bs-target="#other"'
        ));
        self::assertSame([], MenuLink::presentationAttributes(null));
    }

    public function testDestinationsKeepRelativeAndWebAddresses(): void
    {
        foreach (['/oferty', 'oferty/sprzedaz', '#mapa', '?sort=name', 'https://example.test/a?b=c'] as $url) {
            self::assertSame($url, MenuLink::href($url));
        }
        foreach ([null, '', 'file:///local', 'custom:menu', 'https:broken', '//example.test', 'https://u@example.test', "a\tb"] as $url) {
            self::assertSame('#', MenuLink::href($url));
        }
    }
}
