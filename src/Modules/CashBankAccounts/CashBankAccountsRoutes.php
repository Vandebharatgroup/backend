<?php

namespace App\Modules\CashBankAccounts;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;

class CashBankAccountsRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SimpleCrudController('cash_bank_accounts', fn(array $b) => [
            'name' => $b['name'] ?? null,
            'type' => $b['type'] ?? null,
            'balance' => $b['balance'] ?? 0,
        ]);

        $router->get('/api/cashBankAccounts', [$ctrl, 'index']);
        $router->post('/api/cashBankAccounts', [$ctrl, 'store']);
        $router->put('/api/cashBankAccounts/:id', [$ctrl, 'update']);
        $router->delete('/api/cashBankAccounts/:id', [$ctrl, 'destroy']);
    }
}
