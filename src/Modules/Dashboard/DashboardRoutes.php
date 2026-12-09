<?php

namespace App\Modules\Dashboard;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class DashboardRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $router->get('/api/dashboard', [new DashboardController(), 'show'], $auth);
    }
}
