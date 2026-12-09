<?php

namespace App\Modules\Estimates;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class EstimatesRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new EstimatesController();
        $router->get('/api/estimates', [$ctrl, 'index'], $auth);
        $router->post('/api/estimates', [$ctrl, 'store'], $auth);
        $router->put('/api/estimates/:id', [$ctrl, 'updateStatus'], $auth);
        $router->post('/api/estimates/:id/convert', [$ctrl, 'convert'], $auth);
        $router->delete('/api/estimates/:id', [$ctrl, 'destroy'], $auth);
    }
}
