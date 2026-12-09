<?php

namespace App\Modules\CatalogSections;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class CatalogSectionsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new CatalogSectionsController();
        $auth = [[RequireCatalogAuth::class, 'handle']];

        $router->get('/api/catalog/sections', [$ctrl, 'index']);
        $router->post('/api/catalog/sections', [$ctrl, 'store'], $auth);
        $router->put('/api/catalog/sections/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/catalog/sections/:id', [$ctrl, 'destroy'], $auth);
    }
}
