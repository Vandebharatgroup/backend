<?php

namespace App\Modules\Payments;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class PaymentsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new PaymentsController();
        $router->get('/api/payments', [$ctrl, 'index'], $auth);
        $router->post('/api/payments', [$ctrl, 'store'], $auth);
    }
}
