<?php

namespace App\Modules\Products;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class ProductsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new ProductsController();
        $router->get('/api/products', [$ctrl, 'index'], $auth);
        $router->post('/api/products', [$ctrl, 'store'], $auth);
        $router->put('/api/products/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/products/:id', [$ctrl, 'destroy'], $auth);
        $router->post('/api/products/:id/adjust-stock', [$ctrl, 'adjustStock'], $auth);
    }
}
