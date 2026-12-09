<?php

namespace App\Modules\EmailTemplates;

use App\Core\Router;
use App\Modules\Shared\SimpleCrudController;

class EmailTemplatesRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new SimpleCrudController('email_templates', fn(array $b) => [
            'event' => $b['event'] ?? null,
            'subject' => $b['subject'] ?? null,
            'enabled' => !empty($b['enabled']) ? 1 : 0,
        ]);

        $router->get('/api/emailTemplates', [$ctrl, 'index']);
        $router->post('/api/emailTemplates', [$ctrl, 'store']);
        $router->put('/api/emailTemplates/:id', [$ctrl, 'update']);
        $router->delete('/api/emailTemplates/:id', [$ctrl, 'destroy']);
    }
}
