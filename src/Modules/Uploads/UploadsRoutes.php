<?php

namespace App\Modules\Uploads;

use App\Core\Router;

class UploadsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new UploadsController();
        $router->get('/uploads/catalog/:filename', [$ctrl, 'catalog']);
        $router->get('/api/uploads-debug', [$ctrl, 'debug']);
    }
}
