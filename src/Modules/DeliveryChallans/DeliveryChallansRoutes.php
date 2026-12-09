<?php

namespace App\Modules\DeliveryChallans;

use App\Core\Router;

class DeliveryChallansRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new DeliveryChallansController();
        $router->get('/api/delivery-challans', [$ctrl, 'index']);
        $router->post('/api/delivery-challans', [$ctrl, 'store']);
        $router->delete('/api/delivery-challans/:id', [$ctrl, 'destroy']);
    }
}
