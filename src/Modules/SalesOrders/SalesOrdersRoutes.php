<?php

namespace App\Modules\SalesOrders;

use App\Core\Router;

class SalesOrdersRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SalesOrdersController();
        $router->get('/api/sales-orders', [$ctrl, 'index']);
        $router->post('/api/sales-orders', [$ctrl, 'store']);
        $router->put('/api/sales-orders/:id', [$ctrl, 'updateStatus']);
        $router->post('/api/sales-orders/:id/convert', [$ctrl, 'convert']);
        $router->delete('/api/sales-orders/:id', [$ctrl, 'destroy']);
    }
}
