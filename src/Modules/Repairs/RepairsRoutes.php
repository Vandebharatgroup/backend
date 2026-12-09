<?php

namespace App\Modules\Repairs;

use App\Core\Router;

class RepairsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new RepairsController();
        $router->get('/api/repairs', [$ctrl, 'index']);
        $router->post('/api/repairs', [$ctrl, 'store']);
        $router->put('/api/repairs/:id', [$ctrl, 'updateStatus']);
        $router->post('/api/repairs/:id/parts', [$ctrl, 'addPart']);
    }
}
