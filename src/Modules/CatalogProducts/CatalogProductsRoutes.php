<?php

namespace App\Modules\CatalogProducts;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class CatalogProductsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new CatalogProductsController();
        $auth = [[RequireCatalogAuth::class, 'handle']];

        $router->get('/api/catalog/products', [$ctrl, 'index']);
        $router->post('/api/catalog/products', [$ctrl, 'store'], $auth);
        $router->put('/api/catalog/products/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/catalog/products/:id', [$ctrl, 'destroy'], $auth);
    }
}
