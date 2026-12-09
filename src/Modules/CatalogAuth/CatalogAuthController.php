<?php

namespace App\Modules\CatalogAuth;

use App\Core\Request;
use App\Core\Response;
use App\Support\Db;
use App\Support\Jwt;
use App\Support\RateLimiter;

class CatalogAuthController
{
    // Compared against when the email doesn't exist, so a login attempt for a real
    // vs. non-existent account takes the same amount of time either way
    // (password_verify is slow by design) - keeps account existence from leaking
    // through response timing.
    private const DUMMY_HASH = '$2y$10$IeilgoP8t3NfN1EH16CHbuXn046IDFNujl0A4yz.snJneMXU/4Oqe';

    public function login(Request $req): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if (RateLimiter::tooManyAttempts($ip)) {
            Response::json(['error' => 'Too many login attempts. Please try again in 15 minutes.'], 429);
            return;
        }

        $email = $req->input('email');
        $password = $req->input('password');

        if (!is_string($email) || !is_string($password) || trim($email) === '' || $password === '') {
            Response::json(['error' => 'Email and password are required'], 400);
            return;
        }
        if (strlen($email) > 200 || strlen($password) > 200) {
            Response::json(['error' => 'Invalid email or password'], 400);
            return;
        }

        $admin = Db::one('SELECT * FROM catalog_admins WHERE email = :email', ['email' => strtolower(trim($email))]);
        $ok = password_verify($password, $admin['password_hash'] ?? self::DUMMY_HASH);

        if ($admin === null || !$ok) {
            RateLimiter::recordFailure($ip);
            Response::json(['error' => 'Invalid email or password'], 401);
            return;
        }

        $token = Jwt::sign(['sub' => $admin['id'], 'email' => $admin['email']]);
        Response::json(['token' => $token, 'email' => $admin['email']]);
    }

    public function me(Request $req): void
    {
        Response::json(['email' => $req->catalogAdmin['email'] ?? null]);
    }
}
