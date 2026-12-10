<?php

namespace App\Modules\Sales;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class SalesRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SalesController();
        $router->get('/api/sales', [$ctrl, 'index'], $auth);
        $router->post('/api/sales', [$ctrl, 'store'], $auth);
        $router->post('/api/sales/:id/return', [$ctrl, 'returnSale'], $auth);
        $router->delete('/api/sales/:id', [$ctrl, 'destroy'], $auth);
    }
}
