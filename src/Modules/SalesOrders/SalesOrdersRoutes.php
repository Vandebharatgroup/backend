<?php

namespace App\Modules\SalesOrders;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class SalesOrdersRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SalesOrdersController();
        $router->get('/api/sales-orders', [$ctrl, 'index'], $auth);
        $router->post('/api/sales-orders', [$ctrl, 'store'], $auth);
        $router->put('/api/sales-orders/:id', [$ctrl, 'updateStatus'], $auth);
        $router->post('/api/sales-orders/:id/convert', [$ctrl, 'convert'], $auth);
        $router->delete('/api/sales-orders/:id', [$ctrl, 'destroy'], $auth);
    }
}
