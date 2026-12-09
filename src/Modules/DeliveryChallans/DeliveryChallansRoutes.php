<?php

namespace App\Modules\DeliveryChallans;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class DeliveryChallansRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new DeliveryChallansController();
        $router->get('/api/delivery-challans', [$ctrl, 'index'], $auth);
        $router->post('/api/delivery-challans', [$ctrl, 'store'], $auth);
        $router->delete('/api/delivery-challans/:id', [$ctrl, 'destroy'], $auth);
    }
}
