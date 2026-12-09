<?php

namespace App\Support;

use App\Config\Database;
use PDO;

// Small query helpers built on top of PDO prepared statements. Every value ever
// goes through a bound parameter - column/table names come only from fixed,
// developer-written strings in this codebase, never from request input, so
// building those fragments with string interpolation here is safe.
class Db
{
    public static function pdo(): PDO
    {
        return Database::connection();
    }

    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function exec(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    // Inserts $data (column => value) into $table and returns the inserted row's id
    // (taken from $data['id'] - every table in this app uses an app-generated UUID).
    public static function insert(string $table, array $data): string
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($c) => ":$c", $columns);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', array_map(fn($c) => "`$c`", $columns)),
            implode(', ', $placeholders)
        );
        self::exec($sql, $data);
        return (string) $data['id'];
    }

    // Updates the row with the given id in $table, setting every column in $data.
    public static function updateById(string $table, string $id, array $data): void
    {
        // Backticked since a couple of this app's column names (`condition`, `key`)
        // are MySQL reserved words.
        $sets = implode(', ', array_map(fn($c) => "`$c` = :$c", array_keys($data)));
        $sql = "UPDATE $table SET $sets WHERE id = :__id";
        self::exec($sql, array_merge($data, ['__id' => $id]));
    }

    public static function deleteById(string $table, string $id): int
    {
        return self::exec("DELETE FROM $table WHERE id = :id", ['id' => $id]);
    }

    public static function findById(string $table, string $id): ?array
    {
        return self::one("SELECT * FROM $table WHERE id = :id", ['id' => $id]);
    }

    private static int $txDepth = 0;

    // Reentrant: a service that itself calls another transactional service (e.g.
    // converting an estimate delegates to the sale-creation service) just joins
    // the already-open transaction instead of trying to nest a real one, which
    // PDO does not support.
    public static function transaction(callable $fn)
    {
        $pdo = self::pdo();
        $isOutermost = self::$txDepth === 0;
        if ($isOutermost) $pdo->beginTransaction();
        self::$txDepth++;

        try {
            $result = $fn();
            self::$txDepth--;
            if ($isOutermost) $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            self::$txDepth--;
            if ($isOutermost && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
