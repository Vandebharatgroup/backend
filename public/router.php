<?php

// Router script for PHP's built-in dev server (php -S ... -t public router.php)
// and for the test suite: serves an existing static file (uploaded images, the
// built frontend once copied in) directly, otherwise hands off to index.php.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
