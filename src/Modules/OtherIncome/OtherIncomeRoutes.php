<?php

namespace App\Modules\OtherIncome;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Support\DateUtil;
use App\Middleware\RequireCatalogAuth;

class OtherIncomeRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SimpleCrudController('other_income', fn(array $b) => [
            'name' => $b['name'] ?? null,
            'category' => $b['category'] ?? null,
            'amount' => $b['amount'] ?? null,
            'date' => $b['date'] ?? DateUtil::today(),
            'payment_method' => $b['paymentMethod'] ?? 'Cash',
            'description' => $b['description'] ?? null,
        ]);

        $router->get('/api/otherIncome', [$ctrl, 'index'], $auth);
        $router->post('/api/otherIncome', [$ctrl, 'store'], $auth);
        $router->put('/api/otherIncome/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/otherIncome/:id', [$ctrl, 'destroy'], $auth);
    }
}
