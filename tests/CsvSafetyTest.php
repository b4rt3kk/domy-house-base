<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once dirname(__DIR__) . '/src/Base/Services/Csv/Generator.php';

final class CsvSafetyTest extends TestCase
{
    public function testSpreadsheetFormulasAreTextAndNumbersRemainNumbers(): void
    {
        $values = ['=1+1', '+SUM(A1)', '-1+2', '@SUM(A1)', "\t=1", "\r=1", "\n=1", '  =1', 'plain; "text"', '-12.50', -12.5, '01-234', '123456789012345'];
        $csv = new Base\Services\Csv\Generator();
        $csv->setHeaders(['value' => '=header']);
        $csv->setData(array_map(fn($value) => ['value' => $value], $values));
        $stream = fopen('php://temp', 'w+'); fwrite($stream, $csv->getBody()); rewind($stream);
        self::assertSame(["'=header"], fgetcsv($stream, 0, ';', '"', '\\'));
        foreach ($values as $index => $value) {
            self::assertSame([$index < 8 ? "'" . $value : (string) $value], fgetcsv($stream, 0, ';', '"', '\\'));
        }
        fclose($stream);
    }

    public function testStreamUsesMappedColumnsWithEmptyAndLazySources(): void
    {
        $csv = new Base\Services\Csv\Generator();
        $headers = ['name'=>'Nazwa', 'price'=>'Cena'];
        $empty = $csv->openStream($headers, []);
        self::assertSame("Nazwa;Cena\n", stream_get_contents($empty));
        fclose($empty);

        $rows = (static function (): Generator {
            yield ['price'=>'-12.50', 'internal'=>'hidden', 'name'=>'A;B'];
        })();
        $stream = $csv->openStream($headers, $rows);
        self::assertSame("Nazwa;Cena\n\"A;B\";-12.50\n", stream_get_contents($stream));
        fclose($stream);
    }
}
