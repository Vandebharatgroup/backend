<?php

namespace App\Modules\Categories;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Middleware\RequireCatalogAuth;

class CategoriesRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SimpleCrudController('categories', fn(array $b) => [
            'name' => $b['name'] ?? null,
        ]);

        $router->get('/api/categories', [$ctrl, 'index'], $auth);
        $router->post('/api/categories', [$ctrl, 'store'], $auth);
        $router->put('/api/categories/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/categories/:id', [$ctrl, 'destroy'], $auth);
    }
}
