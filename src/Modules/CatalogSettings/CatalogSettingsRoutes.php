<?php

namespace App\Modules\CatalogSettings;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class CatalogSettingsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new CatalogSettingsController();
        $auth = [[RequireCatalogAuth::class, 'handle']];

        $router->get('/api/catalog/settings', [$ctrl, 'show']);
        $router->put('/api/catalog/settings', [$ctrl, 'update'], $auth);
        $router->delete('/api/catalog/settings/hero-image', [$ctrl, 'deleteHeroImage'], $auth);
        $router->delete('/api/catalog/settings/logo', [$ctrl, 'deleteLogo'], $auth);
    }
}
