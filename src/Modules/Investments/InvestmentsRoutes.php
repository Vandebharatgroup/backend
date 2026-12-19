<?php

namespace App\Modules\Investments;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Support\DateUtil;
use App\Middleware\RequireCatalogAuth;

class InvestmentsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SimpleCrudController('investments', fn(array $b) => [
            'amount' => $b['amount'] ?? null,
            'person_name' => $b['personName'] ?? null,
            'date' => $b['date'] ?? DateUtil::today(),
            'payment_method' => $b['paymentMethod'] ?? 'Cash',
            'note' => $b['note'] ?? null,
        ]);

        $router->get('/api/investments', [$ctrl, 'index'], $auth);
        $router->post('/api/investments', [$ctrl, 'store'], $auth);
        $router->put('/api/investments/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/investments/:id', [$ctrl, 'destroy'], $auth);
    }
}
