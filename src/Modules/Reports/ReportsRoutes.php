<?php

namespace App\Modules\Reports;

use App\Core\Router;

class ReportsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new ReportsController();
        $router->get('/api/reports/sales', [$ctrl, 'sales']);
        $router->get('/api/reports/purchases', [$ctrl, 'purchases']);
        $router->get('/api/reports/stock', [$ctrl, 'stock']);
        $router->get('/api/reports/gst', [$ctrl, 'gst']);
        $router->get('/api/reports/pnl', [$ctrl, 'pnl']);
        $router->get('/api/reports/comparison', [$ctrl, 'comparison']);
    }
}
