<?php

namespace App\Modules\Products;

use App\Core\Router;

class ProductsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new ProductsController();
        $router->get('/api/products', [$ctrl, 'index']);
        $router->post('/api/products', [$ctrl, 'store']);
        $router->put('/api/products/:id', [$ctrl, 'update']);
        $router->delete('/api/products/:id', [$ctrl, 'destroy']);
        $router->post('/api/products/:id/adjust-stock', [$ctrl, 'adjustStock']);
    }
}
