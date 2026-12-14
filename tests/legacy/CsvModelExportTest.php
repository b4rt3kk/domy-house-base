<?php

declare(strict_types=1);

use Base\Db\Table\AbstractEntity;
use Base\Db\Table\AbstractModel;
use Base\Services\Csv\Generator as Csv;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\ResultSet\ResultSet;
use Laminas\Db\TableGateway\TableGateway;
use PHPUnit\Framework\TestCase;

final class CsvModelExportTest extends TestCase
{
    public function testSelectPredicatesAndColumnOrderSurviveExport(): void
    {
        $adapter = new Adapter(['driver' => 'Pdo_Sqlite', 'database' => ':memory:']);
        $db = $adapter->getDriver()->getConnection()->getResource();
        $db->exec("CREATE TABLE offers(id INTEGER, name TEXT, ghost INTEGER);
            INSERT INTO offers VALUES(1,'=ukryte',1),(2,'Łódź',0)");
        $prototype = new class extends AbstractEntity {
            protected $headersMapping = ['id' => ['title' => 'ID'], 'name' => ['title' => 'Nazwa']];
        };
        $gateway = new TableGateway('offers', $adapter, null, new ResultSet(ResultSet::TYPE_ARRAYOBJECT, $prototype));
        $model = new class($gateway) extends AbstractModel {
            public function __construct(TableGateway $gateway) { $this->setTableGateway($gateway); }
        };
        $csv = new class($model) extends Csv {
            public function __construct(private AbstractModel $model) {}
            protected function getConfiguredModel() { return $this->model; }
        };
        $csv->setColumns(['name', 'id']);
        $csv->setSelect($model->select()->where(['ghost' => 0])->order('id'));
        self::assertSame("Nazwa;ID\nŁódź;2\n", $csv->getBody());
    }
}
