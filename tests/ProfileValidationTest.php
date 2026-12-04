<?php
declare(strict_types=1);

use Base\Validator\PolishIdentifier;
use Base\Validator\WebsiteAddress;
use PHPUnit\Framework\TestCase;

final class ProfileValidationTest extends TestCase
{
    public function testIdentifiersAndOptionalWebsiteScheme(): void
    {
        self::assertTrue(PolishIdentifier::nip('1234563218'));
        self::assertFalse(PolishIdentifier::nip('1234563219'));
        self::assertTrue(PolishIdentifier::pesel('00000000000'));
        self::assertFalse(PolishIdentifier::pesel(['00000000000']));
        self::assertTrue(WebsiteAddress::isValid('www.example.test'));
        self::assertFalse(WebsiteAddress::isValid('www.example.test', true));
        self::assertTrue(WebsiteAddress::isValid('https://example.test', true));
    }
}
