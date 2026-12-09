<?php

namespace App\Modules\Estimates;

use App\Core\Router;

class EstimatesRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new EstimatesController();
        $router->get('/api/estimates', [$ctrl, 'index']);
        $router->post('/api/estimates', [$ctrl, 'store']);
        $router->put('/api/estimates/:id', [$ctrl, 'updateStatus']);
        $router->post('/api/estimates/:id/convert', [$ctrl, 'convert']);
        $router->delete('/api/estimates/:id', [$ctrl, 'destroy']);
    }
}
