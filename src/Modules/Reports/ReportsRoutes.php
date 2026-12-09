<?php

namespace App\Modules\Reports;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class ReportsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new ReportsController();
        $router->get('/api/reports/sales', [$ctrl, 'sales'], $auth);
        $router->get('/api/reports/purchases', [$ctrl, 'purchases'], $auth);
        $router->get('/api/reports/stock', [$ctrl, 'stock'], $auth);
        $router->get('/api/reports/gst', [$ctrl, 'gst'], $auth);
        $router->get('/api/reports/pnl', [$ctrl, 'pnl'], $auth);
        $router->get('/api/reports/comparison', [$ctrl, 'comparison'], $auth);
    }
}
