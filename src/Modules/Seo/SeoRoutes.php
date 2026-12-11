<?php

namespace App\Modules\Seo;

use App\Core\Router;

class SeoRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SeoController();
        $router->get('/sitemap.xml', [$ctrl, 'sitemap']);
    }
}
