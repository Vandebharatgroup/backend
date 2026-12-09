<?php

namespace App\Modules\DeliveryChallans;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class DeliveryChallansController
{
    public function index(Request $req): void
    {
        $rows = DeliveryChallansService::listDeliveryChallans();
        Response::json(array_map(function ($row) {
            $items = $row['items'];
            $invoiceNo = $row['invoice_no'];
            $customerName = $row['customer_name'];
            unset($row['items'], $row['invoice_no'], $row['customer_name']);
            $c = CaseConvert::camelize($row);
            $c['invoiceNo'] = $invoiceNo;
            $c['customerName'] = $customerName;
            $c['items'] = CaseConvert::camelize($items);
            return $c;
        }, $rows));
    }

    public function store(Request $req): void
    {
        $challan = DeliveryChallansService::createDeliveryChallan($req->body);
        $items = $challan['items'];
        $invoiceNo = $challan['invoice_no'];
        $customerName = $challan['customer_name'];
        unset($challan['items'], $challan['invoice_no'], $challan['customer_name']);
        $c = CaseConvert::camelize($challan);
        $c['invoiceNo'] = $invoiceNo;
        $c['customerName'] = $customerName;
        $c['items'] = CaseConvert::camelize($items);
        Response::json($c);
    }

    public function destroy(Request $req): void
    {
        DeliveryChallansService::deleteDeliveryChallan($req->param('id'));
        Response::json(['ok' => true]);
    }
}
