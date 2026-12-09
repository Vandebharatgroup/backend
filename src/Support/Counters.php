<?php

namespace App\Support;

// Sequential, collision-safe document numbers (PUR-501, INV-1001, ...), same idea
// as the original's fn_next_number(). Must be called inside an existing
// Db::transaction() - the row lock (SELECT ... FOR UPDATE) is what makes two
// concurrent requests get different numbers instead of racing.
class Counters
{
    public static function next(string $key, string $prefix): string
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT next_value FROM counters WHERE `key` = :key FOR UPDATE');
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();
        if ($row === false) throw new ApiException("Unknown counter: $key", 400);

        $value = (int) $row['next_value'];
        Db::exec('UPDATE counters SET next_value = next_value + 1 WHERE `key` = :key', ['key' => $key]);

        return "$prefix-$value";
    }
}
