<?php

namespace App\Modules\Categories;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;

class CategoriesRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SimpleCrudController('categories', fn(array $b) => [
            'name' => $b['name'] ?? null,
        ]);

        $router->get('/api/categories', [$ctrl, 'index']);
        $router->post('/api/categories', [$ctrl, 'store']);
        $router->put('/api/categories/:id', [$ctrl, 'update']);
        $router->delete('/api/categories/:id', [$ctrl, 'destroy']);
    }
}
