<?php

namespace App\Modules\CatalogAuth;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class CatalogAuthRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new CatalogAuthController();
        $router->post('/api/catalog/auth/login', [$ctrl, 'login']);
        $router->get('/api/catalog/auth/me', [$ctrl, 'me'], [[RequireCatalogAuth::class, 'handle']]);
    }
}
