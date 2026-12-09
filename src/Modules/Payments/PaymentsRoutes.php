<?php

namespace App\Modules\Payments;

use App\Core\Router;

class PaymentsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new PaymentsController();
        $router->get('/api/payments', [$ctrl, 'index']);
        $router->post('/api/payments', [$ctrl, 'store']);
    }
}
