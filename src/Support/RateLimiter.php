<?php

namespace App\Support;

use App\Config\Database;
use PDO;

// Brute-force protection for the catalog admin login, backed by a DB table instead
// of an in-memory store (PHP has no long-lived process shared across requests the
// way Node's express-rate-limit middleware does). Same policy as the original:
// 5 attempts per 15 minutes per IP; successful logins don't count against the limit.
class RateLimiter
{
    private const WINDOW_SECONDS = 15 * 60;
    private const MAX_ATTEMPTS = 5;

    public static function tooManyAttempts(string $ip): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM catalog_login_attempts WHERE ip = :ip AND attempted_at > (NOW() - INTERVAL :window SECOND)'
        );
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':window', self::WINDOW_SECONDS, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn() >= self::MAX_ATTEMPTS;
    }

    public static function recordFailure(string $ip): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO catalog_login_attempts (id, ip, attempted_at) VALUES (:id, :ip, NOW())');
        $stmt->execute(['id' => Uuid::v4(), 'ip' => $ip]);
    }
}
