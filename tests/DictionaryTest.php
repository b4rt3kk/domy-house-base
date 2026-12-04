<?php

declare(strict_types=1);

use Base\Db\Table\AbstractModel;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Adapter\Platform\Postgresql;
use Laminas\Db\Sql\Select;
use Laminas\Db\TableGateway\TableGateway;
use PHPUnit\Framework\TestCase;

// Use this checkout's implementation with the consuming application's autoloader.
require_once dirname(__DIR__) . '/src/Base/Dictionary.php';

final class DictionaryTest extends TestCase
{
    private function dictionary(): Base\Dictionary
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('pgsql');
        $pdo->method('quote')->willReturnCallback(static fn ($value) => "'" . str_replace("'", "''", (string) $value) . "'");
        $adapter = $this->createMock(Adapter::class);
        $adapter->method('getPlatform')->willReturn(new Postgresql($pdo));
        $gateway = $this->createMock(TableGateway::class);
        $gateway->method('getAdapter')->willReturn($adapter);
        $model = $this->createMock(AbstractModel::class);
        $model->method('getTableGateway')->willReturn($gateway);
        $model->method('select')->willReturnCallback(static fn () => new Select('cities'));
        $model->method('fetchAll')->willReturnCallback(static function (Select $select) {
            $parameters = $select->getRawState('where')->getExpressionData()[0][1];
            $id = (int) $parameters[1];
            return new ArrayIterator([(object) ['id' => $id, 'name' => 'Miasto ' . $id]]);
        });
        return new class($model) extends Base\Dictionary {
            private array $cache = [];
            public function __construct(private AbstractModel $model) { $this->init(); $this->setNameFields(['name']); }
            protected function getDictionaryModel() { return $this->model; }
            protected function getStorage() {
                return new class($this->cache) {
                    public function __construct(private array &$cache) {}
                    public function hasItem($key) { return array_key_exists($key, $this->cache); }
                    public function getItem($key) { return $this->cache[$key]; }
                    public function addItem($key, $value) { $this->cache[$key] = $value; }
                };
            }
        };
    }

    public function testFilteredLabelsWorkWithApiWarningHandlerAndSeparateCacheEntries(): void
    {
        $dictionary = $this->dictionary();
        set_error_handler(static function ($severity, $message, $file, $line) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $dictionary->setWhere(['id' => [1]]);
            self::assertSame([1 => 'Miasto 1'], $dictionary->getDictionary());
            $dictionary->setWhere(['id' => [2]]);
            self::assertSame([2 => 'Miasto 2'], $dictionary->getDictionary());
            $dictionary->setWhere(['id' => [1]]);
            self::assertSame([1 => 'Miasto 1'], $dictionary->getDictionary());
        } finally {
            restore_error_handler();
        }
    }

    public function testNamedDictionaryDoesNotRequireDatabaseModel(): void
    {
        $dictionary = $this->dictionary();
        $dictionary->setDictionaryName('yes_no');
        $dictionary->setNamedDictionaryCallable(static fn () => [0 => 'Nie', 1 => 'Tak']);
        self::assertSame([0 => 'Nie', 1 => 'Tak'], $dictionary->getDictionary());
    }
    public function testCacheSeparatesProjectionAndSeparator(): void
    {
        $dictionary = $this->dictionary();
        $key = new ReflectionMethod(Base\Dictionary::class, 'getDictionaryCacheKey');
        $keys = [$key->invoke($dictionary)];
        $dictionary->setIdKey('code');
        $keys[] = $key->invoke($dictionary);
        $dictionary->setNameFields(['name', 'code']);
        $keys[] = $key->invoke($dictionary);
        $dictionary->setSeparator(' - ');
        $keys[] = $key->invoke($dictionary);
        self::assertCount(4, array_unique($keys));
    }

    public function testModelReaderCachesByPredicateAndRespectsNamedSourcePrecedence(): void
    {
        $dictionary = new class extends Base\Dictionary {
            protected function getStorage() { return $this->storage; }
            public $storage;
        };
        $dictionary->storage = new class {
            private array $items = [];
            public function hasItem($key) { return array_key_exists($key, $this->items); }
            public function getItem($key) { return $this->items[$key]; }
            public function addItem($key, $value) { $this->items[$key] = $value; }
        };
        $calls = 0;
        $dictionary->setModelDictionaryCallable(static function ($source) use (&$calls) {
            ++$calls;
            return [$source->getWhere()['id'] => $source->getNameFields()[0]];
        });
        $dictionary->init();
        $dictionary->setModelName('cities');
        $dictionary->setNameFields(['name']);
        $dictionary->setWhere(['id' => 0]);
        self::assertSame([0 => 'name'], $dictionary->getDictionary());
        $other = clone $dictionary;
        $other->setWhere(['id' => 9]);
        self::assertSame([9 => 'name'], $other->getDictionary());
        $other->setNameFields(['code']);
        self::assertSame([9 => 'code'], $other->getDictionary());
        self::assertSame([0 => 'name'], $dictionary->getDictionary());
        $other->setDictionaryName('yes_no');
        $other->setNamedDictionaryCallable(static fn () => [0 => 'Nie']);
        self::assertSame([0 => 'Nie'], $other->getDictionary());
        self::assertSame(3, $calls);
    }

    public function testNamedLanguagesDoNotShareValues(): void
    {
        $dictionary = $this->dictionary();
        $dictionary->setDictionaryName('translated');
        $dictionary->setNamedDictionaryCallable(static fn ($d) => [0 => $d->getLanguageCode()]);
        self::assertSame([0 => 'pl_pl'], $dictionary->getDictionary());
        $dictionary->setLanguageCode('en_gb');
        self::assertSame([0 => 'en_gb'], $dictionary->getDictionary());
        $dictionary->setLanguageCode('pl_pl');
        self::assertSame([0 => 'pl_pl'], $dictionary->getDictionary());
    }

}
