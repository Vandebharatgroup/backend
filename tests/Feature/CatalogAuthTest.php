<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\Support\CatalogAuthSeed;
use Tests\TestCase;

class CatalogAuthTest extends TestCase
{
    protected bool $autoAuth = false;

    public function test_logs_in_with_correct_credentials_and_can_fetch_me(): void
    {
        $admin = CatalogAuthSeed::createAdmin('owner@example.com', 'super-secret-password');

        $login = Api::post('/api/catalog/auth/login', ['email' => 'owner@example.com', 'password' => 'super-secret-password']);
        $this->assertSame(200, $login['status']);
        $this->assertSame('owner@example.com', $login['body']['email']);
        $this->assertNotEmpty($login['body']['token']);

        $me = Api::get('/api/catalog/auth/me', ['Authorization: Bearer ' . $login['body']['token']]);
        $this->assertSame(200, $me['status']);
        $this->assertSame('owner@example.com', $me['body']['email']);
    }

    public function test_rejects_a_wrong_password_with_a_generic_error(): void
    {
        CatalogAuthSeed::createAdmin('owner@example.com', 'super-secret-password');

        $login = Api::post('/api/catalog/auth/login', ['email' => 'owner@example.com', 'password' => 'wrong-password']);
        $this->assertSame(401, $login['status']);
        $this->assertSame('Invalid email or password', $login['body']['error']);
    }

    public function test_rejects_a_login_for_a_nonexistent_account_with_the_same_error(): void
    {
        $login = Api::post('/api/catalog/auth/login', ['email' => 'nobody@example.com', 'password' => 'whatever']);
        $this->assertSame(401, $login['status']);
        $this->assertSame('Invalid email or password', $login['body']['error']);
    }

    public function test_rejects_me_without_a_token(): void
    {
        $me = Api::get('/api/catalog/auth/me');
        $this->assertSame(401, $me['status']);
    }

    public function test_rate_limits_repeated_failed_login_attempts(): void
    {
        CatalogAuthSeed::createAdmin('owner@example.com', 'super-secret-password');

        for ($i = 0; $i < 5; $i++) {
            Api::post('/api/catalog/auth/login', ['email' => 'owner@example.com', 'password' => 'wrong']);
        }
        $sixth = Api::post('/api/catalog/auth/login', ['email' => 'owner@example.com', 'password' => 'wrong']);
        $this->assertSame(429, $sixth['status']);

        // a correct password is still blocked once the window's attempt budget is spent
        $correctButBlocked = Api::post('/api/catalog/auth/login', ['email' => 'owner@example.com', 'password' => 'super-secret-password']);
        $this->assertSame(429, $correctButBlocked['status']);
    }
}
