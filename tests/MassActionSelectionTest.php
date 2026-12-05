<?php

namespace BaseTest;

use Base\MassAction\Selection;
use PHPUnit\Framework\TestCase;

final class MassActionSelectionTest extends TestCase
{
    public function testSelectionIsBoundedStrictAndDeduplicated(): void
    {
        self::assertSame(['2', '10'], Selection::ids('10,2,10'));
        foreach (['', '0', '-1', '01', '1,', '1, 2', '1e2', ['1'], str_repeat('9', 20), implode(',', range(1,101))] as $bad) {
            try { Selection::ids($bad); self::fail('Accepted invalid IDs'); }
            catch (\InvalidArgumentException $e) { self::assertNotEmpty($e->getMessage()); }
        }
    }

}
