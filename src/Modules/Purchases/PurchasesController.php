<?php

namespace App\Modules\Purchases;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class PurchasesController
{
    public function index(Request $req): void
    {
        $rows = PurchasesService::listPurchases();
        Response::json(array_map(function ($row) {
            $items = $row['items'];
            $supplierName = $row['supplier_name'];
            unset($row['items'], $row['supplier_name']);
            $c = CaseConvert::camelize($row);
            $c['supplierName'] = $supplierName;
            $c['items'] = CaseConvert::camelize($items);
            return $c;
        }, $rows));
    }

    public function store(Request $req): void
    {
        $data = PurchasesService::createPurchase($req->body);
        $items = $data['items'];
        $supplierName = $data['supplier_name'];
        unset($data['items'], $data['supplier_name']);
        $c = CaseConvert::camelize($data);
        $c['supplierName'] = $supplierName;
        $c['items'] = CaseConvert::camelize($items);
        Response::json($c);
    }

    public function update(Request $req): void
    {
        $data = PurchasesService::updatePurchase($req->param('id'), $req->body);
        $items = $data['items'];
        $supplierName = $data['supplier_name'];
        unset($data['items'], $data['supplier_name']);
        $c = CaseConvert::camelize($data);
        $c['supplierName'] = $supplierName;
        $c['items'] = CaseConvert::camelize($items);
        Response::json($c);
    }

    public function destroy(Request $req): void
    {
        PurchasesService::deletePurchase($req->param('id'));
        Response::json(['success' => true]);
    }
}
