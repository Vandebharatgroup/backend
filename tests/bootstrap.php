<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Config\Env;

// Tests run against a dedicated database (mobileshop_test), never the real
// app database. Set before anything in src/ loads its own copy of the env.
putenv('DB_NAME=mobileshop_test');
$_ENV['DB_NAME'] = 'mobileshop_test';
putenv('CATALOG_JWT_SECRET=test-secret-not-for-production-use-only-in-ci');
$_ENV['CATALOG_JWT_SECRET'] = 'test-secret-not-for-production-use-only-in-ci';

Env::load();

define('TEST_SERVER_HOST', '127.0.0.1');
define('TEST_SERVER_PORT', 4100);
define('TEST_SERVER_BASE', 'http://' . TEST_SERVER_HOST . ':' . TEST_SERVER_PORT);

$root = dirname(__DIR__);
$descriptors = [1 => ['file', $root . '/tests/.server.log', 'w'], 2 => ['file', $root . '/tests/.server.log', 'w']];
// proc_open's $env argument replaces the whole inherited environment rather
// than layering on top of it, so it must be built from the real OS environment
// (getenv(), not $_ENV - CLI SAPI doesn't put PATH etc. into $_ENV by default)
// or the spawned "php" command can't be found on PATH.
$env = array_merge(getenv(), [
    'DB_NAME' => 'mobileshop_test',
    'CATALOG_JWT_SECRET' => 'test-secret-not-for-production-use-only-in-ci',
]);

// bypass_shell is required on Windows: without it, proc_open runs the command
// through cmd.exe, and proc_terminate() below only kills that cmd.exe wrapper,
// leaving the actual spawned php.exe (and its listening socket) orphaned after
// every test run.
$process = proc_open(
    sprintf('php -S %s:%d -t public public/router.php', TEST_SERVER_HOST, TEST_SERVER_PORT),
    $descriptors,
    $pipes,
    $root,
    $env,
    ['bypass_shell' => true]
);

if (!is_resource($process)) {
    fwrite(STDERR, "Could not start the PHP built-in test server.\n");
    exit(1);
}

// Wait for the server to accept connections before any test runs.
$ready = false;
for ($i = 0; $i < 50; $i++) {
    $conn = @fsockopen(TEST_SERVER_HOST, TEST_SERVER_PORT, $errno, $errstr, 0.2);
    if ($conn) {
        fclose($conn);
        $ready = true;
        break;
    }
    usleep(100_000);
}
if (!$ready) {
    fwrite(STDERR, "Test server did not start in time.\n");
    exit(1);
}

register_shutdown_function(function () use ($process) {
    proc_terminate($process);
    proc_close($process);
});
