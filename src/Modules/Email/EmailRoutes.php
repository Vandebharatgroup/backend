<?php

namespace App\Modules\Email;

use App\Core\Router;
use App\Middleware\RequireCatalogAuth;

class EmailRoutes
{
    public static function register(Router $router): void
    {
        $auth = [[RequireCatalogAuth::class, 'handle']];
        $ctrl = new EmailController();
        $router->post('/api/email/send', [$ctrl, 'send'], $auth);
        $router->get('/api/email/logs', [$ctrl, 'logs'], $auth);
    }
}
