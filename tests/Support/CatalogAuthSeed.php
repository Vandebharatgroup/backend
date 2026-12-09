<?php

namespace Tests\Support;

use App\Support\Db;
use App\Support\Jwt;
use App\Support\Uuid;

class CatalogAuthSeed
{
    public static function createAdmin(string $email = 'admin@example.com', string $password = 'correct horse battery staple'): array
    {
        $id = Uuid::v4();
        Db::insert('catalog_admins', [
            'id' => $id, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        return ['id' => $id, 'email' => $email, 'password' => $password];
    }

    public static function tokenFor(array $admin): string
    {
        return Jwt::sign(['sub' => $admin['id'], 'email' => $admin['email']]);
    }
}
