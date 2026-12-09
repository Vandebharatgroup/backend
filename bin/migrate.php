<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Config\Database;
use App\Config\Env;

Env::load();

$pdo = Database::connection();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    name VARCHAR(255) PRIMARY KEY,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

$applied = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$dir = dirname(__DIR__) . '/migrations';
$files = glob("$dir/*.sql");
sort($files);

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        echo "- skip (already applied): $name\n";
        continue;
    }

    echo "- applying: $name\n";
    $sql = file_get_contents($file);
    $statements = array_filter(array_map('trim', explode(";\n", str_replace(";\r\n", ";\n", $sql))));

    // DDL in MySQL/MariaDB commits implicitly, so these statements can't be
    // wrapped in one real transaction - executed sequentially instead, and this
    // file is only marked applied once every statement in it has succeeded.
    try {
        foreach ($statements as $statement) {
            $statement = rtrim($statement, "; \t\n\r\0\x0B");
            if ($statement === '') continue;
            $pdo->exec($statement);
        }
        $stmt = $pdo->prepare('INSERT INTO schema_migrations (name) VALUES (:name)');
        $stmt->execute(['name' => $name]);
    } catch (Throwable $e) {
        fwrite(STDERR, "Migration failed: $name\n{$e->getMessage()}\n");
        exit(1);
    }
}

echo "Migrations up to date.\n";
