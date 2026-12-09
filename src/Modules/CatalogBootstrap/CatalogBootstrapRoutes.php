<?php

namespace App\Modules\CatalogBootstrap;

use App\Core\Router;

class CatalogBootstrapRoutes
{
    public static function register(Router $router): void
    {
        $router->get('/api/catalog/bootstrap', [new CatalogBootstrapController(), 'show']);
    }
}
