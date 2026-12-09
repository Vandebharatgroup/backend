<?php

namespace App\Modules\Repairs;

use App\Core\Request;
use App\Core\Response;
use App\Support\ApiException;
use App\Support\CaseConvert;

class RepairsController
{
    // repairs.repair_no (db) is exposed to the frontend as repairId
    private function withRepairId(array $data): array
    {
        $partsUsed = $data['parts_used'] ?? null;
        $statusHistory = $data['status_history'] ?? null;
        unset($data['parts_used'], $data['status_history']);
        $c = CaseConvert::camelize($data);
        $c['repairId'] = $c['repairNo'] ?? null;
        unset($c['repairNo']);
        if ($partsUsed !== null) $c['partsUsed'] = CaseConvert::camelize($partsUsed);
        if ($statusHistory !== null) $c['statusHistory'] = CaseConvert::camelize($statusHistory);
        return $c;
    }

    public function index(Request $req): void
    {
        $rows = RepairsService::listRepairs();
        Response::json(array_map([$this, 'withRepairId'], $rows));
    }

    public function store(Request $req): void
    {
        Response::json($this->withRepairId(RepairsService::createRepair($req->body)));
    }

    public function updateStatus(Request $req): void
    {
        $status = $req->input('status');
        if (!$status) throw new ApiException('Only status updates are supported on this endpoint', 400);
        Response::json($this->withRepairId(RepairsService::updateRepairStatus($req->param('id'), $status)));
    }

    public function addPart(Request $req): void
    {
        $data = RepairsService::addRepairPart($req->param('id'), $req->input('productId'), (float) $req->input('qty'));
        Response::json($this->withRepairId($data));
    }

    public function update(Request $req): void
    {
        Response::json($this->withRepairId(RepairsService::updateRepairDetails($req->param('id'), $req->body)));
    }

    public function destroy(Request $req): void
    {
        RepairsService::deleteRepair($req->param('id'));
        Response::json(['success' => true]);
    }
}
