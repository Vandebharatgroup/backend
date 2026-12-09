<?php

namespace App\Modules\Suppliers;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Middleware\RequireCatalogAuth;
use App\Support\ApiException;
use App\Support\Db;

class SuppliersRoutes
{
    // Blocks an obviously-duplicate supplier (same name, phone, or GSTIN as
    // an existing one) rather than silently creating a second record for the
    // same vendor. $excludeId is the row's own id on an update, so it doesn't
    // flag itself as a duplicate of itself.
    public static function assertNotDuplicate(array $row, ?string $excludeId): void
    {
        $checks = [
            'name' => 'A supplier with this name already exists',
            'phone' => 'A supplier with this phone number already exists',
            'gstin' => 'A supplier with this GSTIN already exists',
        ];
        foreach ($checks as $field => $message) {
            $value = trim((string) ($row[$field] ?? ''));
            if ($value === '') continue;
            $sql = "SELECT id FROM suppliers WHERE LOWER($field) = LOWER(:value)" . ($excludeId ? ' AND id != :id' : '');
            $params = ['value' => $value];
            if ($excludeId) $params['id'] = $excludeId;
            if (Db::one($sql, $params) !== null) throw new ApiException($message, 400);
        }
    }

    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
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
        ], null, true, [self::class, 'assertNotDuplicate']);

        $router->get('/api/suppliers', [$ctrl, 'index'], $auth);
        $router->post('/api/suppliers', [$ctrl, 'store'], $auth);
        $router->put('/api/suppliers/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/suppliers/:id', [$ctrl, 'destroy'], $auth);
    }
}
