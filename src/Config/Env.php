<?php

namespace App\Config;

use Dotenv\Dotenv;

class Env
{
    private static bool $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) return;
        $root = dirname(__DIR__, 2);
        if (file_exists($root . '/.env')) {
            Dotenv::createImmutable($root)->load();
        }
        self::$loaded = true;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::load();
        // getenv() (real OS-level env vars) takes priority over $_ENV/$_SERVER:
        // phpdotenv's immutable loader only treats a variable as "already set" by
        // checking $_ENV/$_SERVER, not getenv(), so a variable set only at the OS
        // level (e.g. by the test runner's proc_open, or a host's env var panel)
        // otherwise gets silently overwritten by whatever's committed in .env.
        $value = getenv($key);
        if ($value === false || $value === '') $value = $_ENV[$key] ?? $_SERVER[$key] ?? false;
        if ($value === false || $value === null || $value === '') return $default;
        return $value;
    }

    public static function required(string $key): string
    {
        $value = self::get($key);
        if ($value === null) {
            fwrite(STDERR, "Missing required env var: $key. Copy .env.example to .env and fill it in.\n");
            exit(1);
        }
        return $value;
    }
}
