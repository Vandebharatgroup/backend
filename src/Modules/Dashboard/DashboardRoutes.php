<?php

namespace App\Modules\Dashboard;

use App\Core\Router;

class DashboardRoutes
{
    public static function register(Router $router): void
    {
        $router->get('/api/dashboard', [new DashboardController(), 'show']);
    }
}
