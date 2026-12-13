<?php

namespace App\Modules\CashTransfers;

use App\Core\Request;
use App\Core\Response;

class CashTransfersController
{
    public function index(Request $req): void
    {
        Response::json(CashTransfersService::listTransfers());
    }

    public function store(Request $req): void
    {
        Response::json(CashTransfersService::createTransfer($req->body));
    }

    public function destroy(Request $req): void
    {
        CashTransfersService::deleteTransfer($req->param('id'));
        Response::json(['success' => true]);
    }
}
