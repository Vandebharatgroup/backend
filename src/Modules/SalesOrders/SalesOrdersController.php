<?php

namespace App\Modules\SalesOrders;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class SalesOrdersController
{
    public function index(Request $req): void
    {
        $rows = SalesOrdersService::listSalesOrders();
        Response::json(array_map(function ($row) {
            $items = $row['items'];
            unset($row['items']);
            $c = CaseConvert::camelize($row);
            $c['items'] = CaseConvert::camelize($items);
            return $c;
        }, $rows));
    }

    public function store(Request $req): void
    {
        $result = SalesOrdersService::createSalesOrder($req->body);
        $c = CaseConvert::camelize($result['order']);
        $c['items'] = CaseConvert::camelize($result['items']);
        Response::json($c);
    }

    public function updateStatus(Request $req): void
    {
        Response::json(CaseConvert::camelize(SalesOrdersService::updateSalesOrderStatus($req->param('id'), $req->input('status'))));
    }

    public function convert(Request $req): void
    {
        Response::json(CaseConvert::camelize(SalesOrdersService::convertSalesOrder($req->param('id'))));
    }

    public function destroy(Request $req): void
    {
        SalesOrdersService::deleteSalesOrder($req->param('id'));
        Response::json(['ok' => true]);
    }
}
