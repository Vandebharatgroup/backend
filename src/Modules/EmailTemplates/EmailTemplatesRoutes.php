<?php

namespace App\Modules\EmailTemplates;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;
use App\Middleware\RequireCatalogAuth;

class EmailTemplatesRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new SimpleCrudController('email_templates', fn(array $b) => [
            'event' => $b['event'] ?? null,
            'subject' => $b['subject'] ?? null,
            'enabled' => !empty($b['enabled']) ? 1 : 0,
        ]);

        $router->get('/api/emailTemplates', [$ctrl, 'index'], $auth);
        $router->post('/api/emailTemplates', [$ctrl, 'store'], $auth);
        $router->put('/api/emailTemplates/:id', [$ctrl, 'update'], $auth);
        $router->delete('/api/emailTemplates/:id', [$ctrl, 'destroy'], $auth);
    }
}
