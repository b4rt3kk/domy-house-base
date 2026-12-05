<?php

declare(strict_types=1);

use Base\View\Helper\Format;
use PHPUnit\Framework\TestCase;

final class FormatIpTest extends TestCase
{
    /** @dataProvider addresses */
    public function testGeolocationShowsOriginalTextAndLinksOnlyValidAddresses(string $address, bool $linked): void
    {
        $markup = (new Format())->format(Format::FORMAT_IP_GEOLOCATION, $address);
        $dom = new DOMDocument();
        $dom->loadHTML('<main>' . $markup . '</main>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $main = $dom->getElementsByTagName('main')->item(0);
        self::assertSame($address, trim($main->textContent));
        $links = $main->getElementsByTagName('a');
        self::assertCount($linked ? 1 : 0, $links);
        if ($linked) {
            self::assertSame('https://ipgeolocation.io/ip-location/' . rawurlencode($address), $links->item(0)->getAttribute('href'));
        } else {
            self::assertCount(0, $main->getElementsByTagName('*'));
        }
    }

    public static function addresses(): array
    {
        return [['192.0.2.1',true],['2001:db8::1',true],['history <test> "label"',false],['0',false]];
    }
}
