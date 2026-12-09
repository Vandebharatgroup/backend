<?php

namespace App\Modules\CashBankAccounts;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Middleware\RequireCatalogAuth;

class CashBankAccountsRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SimpleCrudController('cash_bank_accounts', fn(array $b) => [
            'name' => $b['name'] ?? null,
            'type' => $b['type'] ?? null,
            'balance' => $b['balance'] ?? 0,
        ]);

        $router->get('/api/cashBankAccounts', [$ctrl, 'index'], $auth);
        $router->post('/api/cashBankAccounts', [$ctrl, 'store'], $auth);
        $router->put('/api/cashBankAccounts/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/cashBankAccounts/:id', [$ctrl, 'destroy'], $auth);
    }
}
