<?php

namespace App\Modules\CashTransfers;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class CashTransfersRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new CashTransfersController();
        $router->get('/api/cash-transfers', [$ctrl, 'index'], $auth);
        $router->post('/api/cash-transfers', [$ctrl, 'store'], $auth);
        $router->delete('/api/cash-transfers/:id', [$ctrl, 'destroy'], $auth);
    }
}
