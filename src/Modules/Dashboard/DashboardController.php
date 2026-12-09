<?php

namespace App\Modules\Dashboard;

use App\Core\Request;
use App\Core\Response;

class DashboardController
{
    public function show(Request $req): void
    {
        Response::json(DashboardService::getDashboardData());
    }
}
