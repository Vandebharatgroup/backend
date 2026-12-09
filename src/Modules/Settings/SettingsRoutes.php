<?php

namespace App\Modules\Settings;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class SettingsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SettingsController();
        $router->get('/api/settings', [$ctrl, 'show'], $auth);
        $router->put('/api/settings', [$ctrl, 'update'], $auth);
    }
}
