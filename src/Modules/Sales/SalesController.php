<?php

namespace App\Modules\Sales;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class SalesController
{
    public function index(Request $req): void
    {
        $rows = SalesService::listSales();
        Response::json(array_map(function ($row) {
            $items = $row['items'];
            $customerName = $row['customer_name'];
            unset($row['items'], $row['customer_name']);
            $c = CaseConvert::camelize($row);
            $c['customerName'] = $customerName;
            $c['items'] = CaseConvert::camelize($items);
            return $c;
        }, $rows));
    }

    public function store(Request $req): void
    {
        $data = SalesService::createSale($req->body);
        $items = $data['items'];
        $customerName = $data['customer_name'];
        unset($data['items'], $data['customer_name']);
        $c = CaseConvert::camelize($data);
        $c['customerName'] = $customerName;
        $c['items'] = CaseConvert::camelize($items);
        Response::json($c);
    }

    public function returnSale(Request $req): void
    {
        $data = SalesService::returnSale($req->param('id'));
        Response::json(CaseConvert::camelize($data));
    }

    public function destroy(Request $req): void
    {
        SalesService::deleteSale($req->param('id'));
        Response::json(['success' => true]);
    }
}
