<?php

namespace App\Modules\Settings;

use App\Core\Router;

class SettingsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SettingsController();
        $router->get('/api/settings', [$ctrl, 'show']);
        $router->put('/api/settings', [$ctrl, 'update']);
    }
}
