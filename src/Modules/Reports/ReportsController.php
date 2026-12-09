<?php

namespace App\Modules\Reports;

use App\Core\Request;
use App\Core\Response;

class ReportsController
{
    public function sales(Request $req): void
    {
        Response::json(ReportsService::salesReport($req->queryParam('from'), $req->queryParam('to')));
    }

    public function purchases(Request $req): void
    {
        Response::json(ReportsService::purchasesReport($req->queryParam('from'), $req->queryParam('to')));
    }

    public function stock(Request $req): void
    {
        Response::json(ReportsService::stockReport());
    }

    public function gst(Request $req): void
    {
        Response::json(ReportsService::gstReport($req->queryParam('from'), $req->queryParam('to')));
    }

    public function pnl(Request $req): void
    {
        Response::json(ReportsService::pnlReport($req->queryParam('from'), $req->queryParam('to')));
    }

    public function comparison(Request $req): void
    {
        Response::json(ReportsService::comparisonReport());
    }
}
