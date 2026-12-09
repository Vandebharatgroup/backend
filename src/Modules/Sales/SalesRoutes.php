<?php

namespace App\Modules\Sales;

use App\Core\Router;

class SalesRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SalesController();
        $router->get('/api/sales', [$ctrl, 'index']);
        $router->post('/api/sales', [$ctrl, 'store']);
        $router->post('/api/sales/:id/return', [$ctrl, 'returnSale']);
    }
}
