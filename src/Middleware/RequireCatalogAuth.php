<?php

namespace App\Middleware;

use App\Core\Request;
use App\Support\ApiException;
use App\Support\Jwt;

class RequireCatalogAuth
{
    public static function handle(Request $req): void
    {
        $header = $req->header('authorization') ?? '';
        $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
        if (!$token) {
            throw new ApiException('Not authenticated', 401);
        }
        $claims = Jwt::verify($token);
        if ($claims === null) {
            throw new ApiException('Invalid or expired session', 401);
        }
        $req->catalogAdmin = $claims;
    }
}
