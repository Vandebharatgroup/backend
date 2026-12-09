<?php

namespace App\Modules\Expenses;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Support\DateUtil;

class ExpensesRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SimpleCrudController('expenses', fn(array $b) => [
            'exp_no' => $b['expNo'] ?? null,
            'name' => $b['name'] ?? null,
            'category' => $b['category'] ?? null,
            'amount' => $b['amount'] ?? null,
            'date' => $b['date'] ?? DateUtil::today(),
            'payment_method' => $b['paymentMethod'] ?? 'Cash',
            'paid_from' => $b['paidFrom'] ?? null,
            'description' => $b['description'] ?? null,
        ]);

        $router->get('/api/expenses', [$ctrl, 'index']);
        $router->post('/api/expenses', [$ctrl, 'store']);
        $router->put('/api/expenses/:id', [$ctrl, 'update']);
        $router->delete('/api/expenses/:id', [$ctrl, 'destroy']);
    }
}
