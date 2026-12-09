<?php

namespace App\Modules\Email;

use App\Core\Router;

class EmailRoutes
{
    public static function register(Router $router): void
    {
        $ctrl = new EmailController();
        $router->post('/api/email/send', [$ctrl, 'send']);
        $router->get('/api/email/logs', [$ctrl, 'logs']);
    }
}
