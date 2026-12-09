<?php

namespace App\Modules\Email;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class EmailController
{
    public function send(Request $req): void
    {
        Response::json(CaseConvert::camelize(EmailService::logEmailAttempt($req->body)));
    }

    public function logs(Request $req): void
    {
        Response::json(CaseConvert::camelize(EmailService::listEmailLogs()));
    }
}
