<?php
namespace Base\Db\Table;

use Laminas\Db\TableGateway\TableGatewayInterface;

abstract class AbstractModel
{
    use \Base\Traits\ServiceManagerTrait;
    
    protected $data;
    
    protected $tableGateway;
    
    protected $primaryKey = 'id';
    
    protected $sequenceName;
    
    protected $serviceManager;
    
    protected $creatorColumnName = 'created_by';
    
    protected $useCache = true;
    
    public function __construct(TableGatewayInterface $tableGateway, $serviceManager = null)
    {
        $this->setTableGateway($tableGateway);
        $this->setServiceManager($serviceManager);
    }
    
    public function getCreatorColumnName()
    {
        return $this->creatorColumnName;
    }

    public function setCreatorColumnName($creatorColumnName)
    {
        $this->creatorColumnName = $creatorColumnName;
    }
    
    public function getPrimaryKey()
    {
        return $this->primaryKey;
    }

    public function setPrimaryKey($primaryKey)
    {
        $this->primaryKey = $primaryKey;
    }
    
    public function getUseCache()
    {
        return $this->useCache;
    }

    public function setUseCache($useCache)
    {
        $this->useCache = !empty($useCache);
    }

    public function getData()
    {
        return $this->data;
    }

    /**
     * @return \Laminas\Db\TableGateway\TableGateway
     */
    public function getTableGateway()
    {
        return $this->tableGateway;
    }

    /**
     * @return \Base\Db\Table\AbstractEntity
     */
    public function getEntity()
    {
        $tableGateway = $this->getTableGateway();
        $resultSetPrototype = $tableGateway->getResultSetPrototype();
        /* @var $resultSetPrototype \Laminas\Db\ResultSet\ResultSet */
        $entity = $resultSetPrototype->getArrayObjectPrototype();
        
        return $entity;
    }

    public function setData($data)
    {
        $this->data = $data;
    }

    public function setTableGateway($tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getSequenceName()
    {
        $sequenceName = $this->sequenceName;
        $tableGateway = $this->getTableGateway();
        $platform = $tableGateway->getAdapter()
            ->getDriver()
            ->getDatabasePlatformName();
        
        $primaryKey = $this->getPrimaryKey();
        $table = $tableGateway->getTable();
        
        if ($table instanceof \Laminas\Db\Sql\TableIdentifier) {
            $table = $table->getTable();
        }
        
        if (empty($sequenceName)) {
            switch ($platform) {
                case 'Postgresql':
                    $sequenceName = $table . '_' . $primaryKey . '_seq';
                    break;
                default:
                    throw new \Exception(sprintf("Dla platformy %s nie określono sposobu pobierania nazwy sekwencji i nie została ona określona w konfiguracji", $platform));
            }
        }
        
        return $sequenceName;
    }
    
    /**
     * Sprawdź czy tabela do której przypisany jest model istnieje w bazie danych
     * @return boolean
     * @throws \Exception
     */
    public function isTableExists()
    {
        $return = false;
        $tableGateway = $this->getTableGateway();
        $tableName = $this->getTableName();
        
        $platform = $tableGateway->getAdapter()
                ->getDriver()
                ->getDatabasePlatformName();
        
        $adapter = $this->getTableGateway()->getAdapter()->getDriver()->getConnection();
        
        switch ($platform) {
            case 'Postgresql':
                $sql = "SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = '%s' AND table_name = '%s');";
                $result = $adapter->execute(sprintf($sql, $tableGateway->getTable()->getSchema(), $tableGateway->getTable()->getTable()));
                
                $return = $result->current()['exists'];
                break;
            default:
                throw new \Exception(sprintf("Dla platformy %s nie określono sposobu sprawdzania istnienia tabeli", $platform));
        }
        
        return $return;
    }

    public function setSequenceName($sequenceName)
    {
        $this->sequenceName = $sequenceName;
    }
    
    public function setArrayObjectPrototype($entity)
    {
        if (is_string($entity)) {
            $entity = new $entity();
        }
        
        if (!$entity instanceof \Base\Db\Table\AbstractEntity) {
            throw new \Exception(sprintf("Obiekt entity musi dziedziczyć po %s", AbstractEntity::class));
        }
        
        $this->getTableGateway()->getResultSetPrototype()->setArrayObjectPrototype($entity);
    }
    
    /**
     * Create table row and returns its id
     * @param \Base\Db\Table\AbstractEntity $entity
     * @return integer
     */
    public function createRow(AbstractEntity $entity)
    {
        $tableGateway = $this->getTableGateway();
        $data = $entity->getData();
        $columns = $this->getTableColumns();
        $serviceManager = $this->getServiceManager();
        
        if ($serviceManager instanceof \Laminas\ServiceManager\ServiceManager) {
            $authenticationService = $serviceManager->get(\Base\Services\Auth\AuthenticationService::class);
            
            if ($authenticationService->getIdentity()) {
                $idUser = $authenticationService->getIdentity()->id;
            }
            
            if (!empty($idUser)) {
                $data[$this->getCreatorColumnName()] = $idUser;
            }
        }
        
        // usunięcie kolumn z pustymi wartościami
        foreach ($data as $key => $value) {
            if (empty($value) && $value !== 0 && $data[$key] !== '0') {
                unset($data[$key]);
            }
        }

        $insertData = array_intersect_key($data, $columns);
        unset($insertData[$this->getPrimaryKey()]);
        
        $tableGateway->insert($insertData);
        
        $id = $tableGateway->getAdapter()
            ->getDriver()
            ->getLastGeneratedValue($this->getSequenceName());
        
        if ($this->getUseCache()) {
            $this->clearCache();
        }
        
        return $id;
    }
    
    /**
     * @return \Laminas\Db\Metadata\Object\ColumnObject[]
     */
    public function getTableColumns()
    {
        $return = [];
        $tableGateway = $this->getTableGateway();
        $adapter = $tableGateway->adapter;
        $table = $tableGateway->getTable();
        $schema = null;
        
        if ($table instanceof \Laminas\Db\Sql\TableIdentifier) {
            $schema = $table->getSchema();
            $table = $table->getTable();
        }
        
        $metaData = \Laminas\Db\Metadata\Source\Factory::createSourceFromAdapter($adapter);
        
        $columns = $metaData->getColumns($table, $schema);
        
        foreach ($columns as $column) {
            $name = $column->getName();
            
            $return[$name] = $column;
        }
        
        return $return;
    }
    
    public function getTableName()
    {
        $tableGateway = $this->getTableGateway();
        $table = $tableGateway->getTable();
        $schema = null;
        
        if ($table instanceof \Laminas\Db\Sql\TableIdentifier) {
            $schema = $table->getSchema();
            $table = $table->getTable();
        }
        
        $name = null;
        
        if (!empty($schema)) {
            $name .= $schema . '.';
        }
        
        $name .= $table;
        
        return $name;
    }
    
    /**
     * @return \Laminas\Db\Sql\Select
     */
    public function select()
    {
        $tableGateway = $this->getTableGateway();
        $table = $tableGateway->getTable();
        
        $select = new \Laminas\Db\Sql\Select($table);
        
        return $select;
    }
    
    /**
     * @param \Laminas\Db\Sql\Select $where
     * @return \Base\Db\Table\AbstractEntity
     */
    public function fetchRow($where = null)
    {
        if (!$where instanceof \Laminas\Db\Sql\Select) {
            $select = $this->select();
            
            if (!empty($where)) {
                $select->where($where);
            }
        } else {
            $select = $where;
        }
        
        $select->limit(1);
        
        if (!$this->getUseCache()) {
            return $this->getTableGateway()->selectWith($select)->current();
        }
        $storage = $this->getStorage();
        $cacheKey = $this->getCacheKey($select);
        
        $row = $storage->getItem($cacheKey);
        
        if (empty($row)) {
            $tableGateway = $this->getTableGateway();
            $data = $tableGateway->selectWith($select);
            /* @var $data \Laminas\Db\ResultSet\ResultSet */
            $row = $data->current();
            
            $storage->setItem($cacheKey, $row);
        }
        
        return $row;
    }
    
    /**
     * @param \Laminas\Db\Sql\Select $where
     * @return \Laminas\Db\ResultSet\ResultSet
     */
    public function fetchAll($where = null)
    {
        if ($where instanceof \Laminas\Db\Sql\Combine) {
            $connection = $this->getTableGateway()->getAdapter()->getDriver()->getConnection();
            $data = $connection->execute($where->getSqlString($this->getTableGateway()->getAdapter()->getPlatform()));
            
            $prototype = $this->getTableGateway()->getResultSetPrototype();
            /* @var $prototype \Laminas\Db\ResultSet\ResultSet */
            $prototype->initialize($data);
            
            return $prototype;
        } else if (!$where instanceof \Laminas\Db\Sql\Select) {
            $select = $this->select();
            
            if (!empty($where)) {
                $select->where($where);
            }
        } else {
            $select = $where;
        }
        
        $tableGateway = $this->getTableGateway();
        
        if ($this->getUseCache()) {
            $storage = $this->getStorage();
            $cacheKey = $this->getCacheKey($select);
            // @todo należy uprościć, tak żeby nie powtarzać kodu pobierania selectWith
            $isError = false;
            
            try {
                $item = $storage->getItem($cacheKey);
            } catch (\Exception $e) {
                // @todo do ogarnięcia
                $isError = true;
            }
            
            // w przypadku gdy używane jest cache
            if (empty($item) && !$isError) {
                // cache nie jest jeszcze uzupełniony
                $data = $this->prepareResultSetForCaching($tableGateway->selectWith($select));
                
                $storage->setItem($cacheKey, $data);
            } else if ($isError) {
                // w przypadku błędu pobranie z bazy
                $data = $tableGateway->selectWith($select);
            } else {
                // dane istnieją w cache, pobranie ich do zwrócenia
                $data = $item;
            }
        } else {
            // cache nie jest używane
            // pobranie danych bezpośrednio z bazy danych
            $data = $tableGateway->selectWith($select);
            /* @var $data \Laminas\Db\ResultSet\ResultSet */
        }
        
        return $data;
    }
    
    /** Uncached export of a caller-scoped select; one cursor on PostgreSQL. */
    public function exportRows($where = null): iterable
    {
        // A consumer may enforce row visibility or transform its result in fetchAll().
        if ((new \ReflectionMethod($this, 'fetchAll'))->getDeclaringClass()->getName() !== self::class) {
            foreach ($this->fetchAll($where) as $row) {
                yield $row instanceof AbstractEntity ? $row->toArray() : $row;
            }
            return;
        }
        $gateway = $this->getTableGateway();
        $adapter = $gateway->getAdapter();
        $select = $where;
        if (!$select instanceof \Laminas\Db\Sql\Select && !$select instanceof \Laminas\Db\Sql\Combine) {
            $select = $this->select();
            if ($where !== null) {
                $select->where($where);
            }
        }
        $connection = $adapter->getDriver()->getConnection();
        $resource = $connection->getResource();
        $sql = $gateway->getSql()->buildSqlString($select);
        if ($resource instanceof \PDO && $resource->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            yield from \Base\Services\Csv\PostgresRows::read($resource, $sql);
            return;
        }
        yield from $connection->execute($sql);
    }

    /**
     * @param array|mixed $data
     * @param array|mixed $where
     * @return integer Liczba wierszy, których dotyczyło zapytanie
     */
    public function update($data, $where)
    {
        $tableGateway = $this->getTableGateway();
        $columns = $this->getTableColumns();
        
        // usunięcie kolumn nie występujących w tej tabeli
        // lub z pustymi wartościami
        foreach (array_keys($data) as $key) {
            if (!in_array($key, array_keys($columns))) {
                unset($data[$key]);
                continue;
            }
            
            if ((empty($data[$key]) && $data[$key] !== 0 && $data[$key] !== '0')) {
                // podstawienie null gdy przekazana wartość ma być pusta
                $data[$key] = new \Laminas\Db\Sql\Expression("NULL");
            }
        }
        
        $return = $tableGateway->update($data, $where);
        
        if ($this->getUseCache()) {
            // w przypadku używania cache wyczyszczenie danych
            $this->clearCache();
        }
        
        return $return;
    }
    
    /** Read current rows, optionally locking them within the caller's transaction (PostgreSQL). */
    public function fetchMassRows(array $ids, array $contextColumns = [], bool $lock = false): array
    {
        $ids = \Base\MassAction\Selection::ids(implode(',', $ids));
        $gateway = $this->getTableGateway();
        $sql = $gateway->getSql();
        $select = $sql->select();
        $select->columns(array_values(array_unique(array_merge(
            [$this->getPrimaryKey(), $this->getCreatorColumnName(), 'ghost'], $contextColumns
        ))));
        $select->where->in($this->getPrimaryKey(), $ids);
        $select->order($this->getPrimaryKey());
        $statement = $sql->prepareStatementForSqlObject($select);
        if ($lock) $statement->setSql($statement->getSql() . ' FOR UPDATE');
        return iterator_to_array($statement->execute(), false);
    }

    /** Validate the entire locked selection before any write; callbacks are trusted application code. */
    public function updateMass(array $ids, array $changes, int $actorId, callable $authorize, callable $validate, array $contextColumns = []): int
    {
        $ids = \Base\MassAction\Selection::ids(implode(',', $ids));
        $entity = $this->getEntity();
        if (!$entity->getAllowMassActions() || !$changes || $actorId < 1
            || array_diff_key($changes, $entity->getMassEditableFields())) {
            throw new \InvalidArgumentException('Niedozwolony zakres edycji masowej.');
        }
        foreach ($changes as $field => $value) {
            if ($value === null && empty($entity->getMassEditableFields()[$field]['nullable'])) {
                throw new \InvalidArgumentException('To pole nie dopuszcza wyczyszczenia.');
            }
        }
        $connection = $this->getTableGateway()->getAdapter()->getDriver()->getConnection();
        $cache = $this->getUseCache();
        $connection->beginTransaction();
        try {
            $rows = $this->fetchMassRows($ids, $contextColumns, true);
            if (count($rows) !== count($ids)) throw new \Base\MassAction\Rejection('Co najmniej jeden rekord nie jest już dostępny.');
            foreach ($rows as $row) {
                if (!empty($row['ghost']) || !$authorize($row)) {
                    throw new \Base\MassAction\Rejection('Brak dostępu do co najmniej jednego wybranego rekordu.');
                }
                $validate($row, $changes);
            }
            $where = new \Laminas\Db\Sql\Where();
            $where->in($this->getPrimaryKey(), $ids);
            $this->setUseCache(false);
            $count = $this->update($changes + [
                'changed_by' => $actorId, 'changed_at' => new \Laminas\Db\Sql\Expression('CURRENT_TIMESTAMP'),
            ], $where);
            if ($count !== count($ids)) throw new \RuntimeException('Incomplete mass update.');
            $storage = $cache ? $this->getStorage() : null;
            $versioned = $storage instanceof \Base\Cache\VersionedStorage;
            if ($versioned) {
                // getStorage opens a scope on this gateway's PDO. A failed flush must abort the write.
                $storage->flush();
            }
            $connection->commit();
        } catch (\Throwable $error) {
            $connection->rollback();
            throw $error;
        } finally {
            $this->setUseCache($cache);
        }
        if ($cache && !$versioned) $this->clearCache();
        return $count;
    }

    public function clearCache()
    {
        \Base\Cache\StorageProvider::invalidate($this->getStorage());
    }
    
    /**
     * Wstaw wiele wierszy na raz
     * @param array $data
     * @param integer $chunkSize
     */
    public function insertMultiple($data, $chunkSize = 10000)
    {
        $entity = $this->getEntity();
        
        $tableGateway = $this->getTableGateway();
        $platform = $tableGateway->getAdapter()->getPlatform();
        // pobranie kolumn z definicji tabeli
        $tableColumns = $this->getTableColumns();
        // pobranie kolumn na podstawie pierwszego wiersza z przekazanej tablicy
        // i skonfrontowanie tego z kolumnami definicji tabeli
        $columns = array_intersect(array_keys($tableColumns), array_keys($data[0]));
        
        $serviceManager = $this->getServiceManager();
        
        if ($serviceManager instanceof \Laminas\ServiceManager\ServiceManager) {
            $authenticationService = $serviceManager->get(\Base\Services\Auth\AuthenticationService::class);
            
            if ($authenticationService->getIdentity()) {
                $idUser = $authenticationService->getIdentity()->id;
            }
        }
        
        $chunks = array_chunk($data, $chunkSize);
        
        foreach ($chunks as $chunk) {
            // przygotowanie zapytania do bezpośredniego wstawienia
            $query = "INSERT INTO " . $this->getTableName() . "(" . implode(", ", $columns) . ") VALUES ";
            
            foreach ($chunk as $row) {
                $queryRow = "(";
                $queryValues = null;
                
                foreach ($columns as $column) {
                    switch (true) {
                        case $tableColumns[$column]->getDataType() === 'boolean':
                            $queryValues .= ($row[$column] === true ? "true" : "false") . ", ";
                            break;
                        case empty($row[$column]) && $row[$column] !== 0 && $row[$column] !== '0':
                            $queryValues .= "NULL, ";
                            break;
                        case is_numeric($row[$column]):
                            $queryValues .= $row[$column] . ", ";
                            break;
                        default:
                            $queryValues .= $platform->quoteValue($row[$column]) . ", ";
                    }
                }
                
                $queryRow .= rtrim($queryValues, ", ") .  "),";
                
                $query .= $queryRow;
            }
            
            $tableGateway->getAdapter()->getDriver()->getConnection()->execute(rtrim($query, ", "));
        }
        
        if ($this->getUseCache()) {
            $this->clearCache();
        }
    }
    
    protected function getStorage()
    {
        $services = $this->getServiceManager();
        if ($services->has(\Base\Cache\StorageScopeFactory::class)) {
            $connection = $this->getTableGateway()->getAdapter()->getDriver()->getConnection()->getResource();
            if ($connection instanceof \PDO) {
                return \Base\Cache\StorageProvider::get($services, $connection);
            }
        }
        return \Base\Cache\StorageProvider::get($services);
    }
    
    protected function getCachePrefix()
    {
        return md5(get_class($this)) . '_';
    }
    
    protected function getCacheKey($select)
    {
        $prefix = $this->getCachePrefix();
        $key = $prefix;
        
        if ($select instanceof \Laminas\Db\Sql\Select) {
            $key .= md5($select->getSqlString($this->getTableGateway()->getAdapter()->getPlatform()));
        } else {
            $key .= md5(serialize($select));
        }
        
        return $key;
    }
    
    protected function prepareResultSetForCaching(\Laminas\Db\ResultSet\ResultSet $resultSet)
    {
        $return = new \Base\Db\ResultSet\ResultSet();
        $return->setArrayObjectPrototype($resultSet->getArrayObjectPrototype());
        
        $iterator = new \Base\Db\ResultSet\Iterator();
        
        foreach ($resultSet as $row) {
            $prototype = clone $return->getArrayObjectPrototype();
            
            if (method_exists($prototype, 'clearRedundantData')) {
                //$prototype->clearRedundantData();
            }
            
            if (!empty($row)) {
                $prototype->exchangeArray($row->toArray());
                $iterator->add($prototype);
            }
        }
        
        $return->initialize($iterator);
        
        return $return;
    }
}
