<?php

namespace App\Modules\Purchases;

use App\Core\Router;

class PurchasesRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new PurchasesController();
        $router->get('/api/purchases', [$ctrl, 'index']);
        $router->post('/api/purchases', [$ctrl, 'store']);
    }
}
