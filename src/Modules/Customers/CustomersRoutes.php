<?php

namespace App\Modules\Customers;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Support\CaseConvert;
use App\Middleware\RequireCatalogAuth;

class CustomersRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        // customers.group_name is exposed to the frontend as "group"
        $fromRow = function (array $row) {
            $c = CaseConvert::camelize($row);
            $c['group'] = $c['groupName'] ?? null;
            unset($c['groupName']);
            return $c;
        };

        $ctrl = new SimpleCrudController('customers', fn(array $b) => [
            'name' => $b['name'] ?? null,
            'phone' => $b['phone'] ?? null,
            'alt_phone' => $b['altPhone'] ?? null,
            'email' => $b['email'] ?? null,
            'gstin' => $b['gstin'] ?? null,
            'billing_address' => $b['billingAddress'] ?? null,
            'shipping_address' => $b['shippingAddress'] ?? null,
            'city' => $b['city'] ?? null,
            'state' => $b['state'] ?? null,
            'pin_code' => $b['pinCode'] ?? null,
            'group_name' => $b['group'] ?? 'Retail',
            'credit_limit' => $b['creditLimit'] ?? 0,
            'opening_balance' => $b['openingBalance'] ?? 0,
            'notes' => $b['notes'] ?? null,
        ], $fromRow);

        $router->get('/api/customers', [$ctrl, 'index'], $auth);
        $router->post('/api/customers', [$ctrl, 'store'], $auth);
        $router->put('/api/customers/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/customers/:id', [$ctrl, 'destroy'], $auth);
    }
}
