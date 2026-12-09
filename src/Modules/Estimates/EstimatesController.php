<?php

namespace App\Modules\Estimates;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class EstimatesController
{
    public function index(Request $req): void
    {
        $rows = EstimatesService::listEstimates();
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
        $result = EstimatesService::createEstimate($req->body);
        $c = CaseConvert::camelize($result['estimate']);
        $c['items'] = CaseConvert::camelize($result['items']);
        Response::json($c);
    }

    public function updateStatus(Request $req): void
    {
        Response::json(CaseConvert::camelize(EstimatesService::updateEstimateStatus($req->param('id'), $req->input('status'))));
    }

    public function convert(Request $req): void
    {
        Response::json(CaseConvert::camelize(EstimatesService::convertEstimate($req->param('id'))));
    }

    public function destroy(Request $req): void
    {
        EstimatesService::deleteEstimate($req->param('id'));
        Response::json(['ok' => true]);
    }
}
