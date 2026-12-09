<?php

namespace App\Modules\Suppliers;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;

class SuppliersRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SimpleCrudController('suppliers', fn(array $b) => [
            'name' => $b['name'] ?? null,
            'contact_person' => $b['contactPerson'] ?? null,
            'phone' => $b['phone'] ?? null,
            'alt_phone' => $b['altPhone'] ?? null,
            'email' => $b['email'] ?? null,
            'gstin' => $b['gstin'] ?? null,
            'address' => $b['address'] ?? null,
            'opening_balance' => $b['openingBalance'] ?? 0,
            'payment_terms' => $b['paymentTerms'] ?? null,
            'notes' => $b['notes'] ?? null,
        ]);

        $router->get('/api/suppliers', [$ctrl, 'index']);
        $router->post('/api/suppliers', [$ctrl, 'store']);
        $router->put('/api/suppliers/:id', [$ctrl, 'update']);
        $router->delete('/api/suppliers/:id', [$ctrl, 'destroy']);
    }
}
