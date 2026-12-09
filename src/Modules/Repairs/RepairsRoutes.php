<?php

namespace App\Modules\Repairs;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class RepairsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new RepairsController();
        $router->get('/api/repairs', [$ctrl, 'index'], $auth);
        $router->post('/api/repairs', [$ctrl, 'store'], $auth);
        $router->put('/api/repairs/:id', [$ctrl, 'updateStatus'], $auth);
        $router->put('/api/repairs/:id/details', [$ctrl, 'update'], $auth);
        $router->delete('/api/repairs/:id', [$ctrl, 'destroy'], $auth);
        $router->post('/api/repairs/:id/parts', [$ctrl, 'addPart'], $auth);
    }
}
