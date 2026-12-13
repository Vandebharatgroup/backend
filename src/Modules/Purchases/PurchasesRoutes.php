<?php

namespace App\Modules\Purchases;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class PurchasesRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new PurchasesController();
        $router->get('/api/purchases', [$ctrl, 'index'], $auth);
        $router->post('/api/purchases', [$ctrl, 'store'], $auth);
        $router->put('/api/purchases/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/purchases/:id', [$ctrl, 'destroy'], $auth);
    }
}
