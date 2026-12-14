<?php

declare(strict_types=1);

namespace Base\Services\Csv;

use Generator;
use PDO;

/** A single PostgreSQL snapshot, including when the caller owns the transaction. */
final class PostgresRows
{
    /** SQL and identifiers belong to the report. Bind filter values separately. */
    public static function read(PDO $db, string $sql, array $parameters = []): Generator
    {
        $cursor = 'csv_' . bin2hex(random_bytes(12));
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        }
        $declared = false;
        try {
            $statement = $db->prepare("DECLARE $cursor NO SCROLL CURSOR FOR $sql");
            $statement->execute($parameters);
            $declared = true;
            do {
                $batch = $db->query("FETCH FORWARD 512 FROM $cursor");
                $count = 0;
                while ($row = $batch->fetch(PDO::FETCH_ASSOC)) {
                    ++$count;
                    yield $row;
                }
                $batch->closeCursor();
            } while ($count === 512);
            $db->exec("CLOSE $cursor");
            $declared = false;
            if ($ownsTransaction) {
                $db->commit();
            }
        } finally {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif ($declared && $db->inTransaction()) {
                // A failed SQL statement can already have aborted the caller's transaction.
                try {
                    $db->exec("CLOSE $cursor");
                } catch (\PDOException $error) {
                    if ($error->getCode() !== '25P02') {
                        throw $error;
                    }
                }
            }
        }
    }
}
