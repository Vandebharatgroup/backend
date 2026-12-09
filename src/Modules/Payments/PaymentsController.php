<?php

namespace App\Modules\Payments;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class PaymentsController
{
    public function index(Request $req): void
    {
        Response::json(CaseConvert::camelize(PaymentsService::listPayments()));
    }

    public function store(Request $req): void
    {
        Response::json(CaseConvert::camelize(PaymentsService::recordPayment($req->body)));
    }
}
