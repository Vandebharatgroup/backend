<?php

namespace App\Modules\CatalogSections;

use App\Core\Request;
use App\Core\Response;
use App\Support\ApiException;
use App\Support\CaseConvert;
use App\Support\Db;
use App\Support\Uuid;

class CatalogSectionsController
{
    private function toRow(array $b): array
    {
        return [
            'title' => $b['title'] ?? null,
            'subtitle' => $b['subtitle'] ?? null,
            'sort_order' => $b['sortOrder'] ?? 0,
            'visible' => array_key_exists('visible', $b) ? (!empty($b['visible']) ? 1 : 0) : 1,
        ];
    }

    public function index(Request $req): void
    {
        $rows = Db::all('SELECT * FROM catalog_sections ORDER BY sort_order ASC');
        Response::json(CaseConvert::camelize($rows));
    }

    public function store(Request $req): void
    {
        $row = $this->toRow($req->body);
        $row['id'] = Uuid::v4();
        $row['created_at'] = gmdate('Y-m-d H:i:s');
        Db::insert('catalog_sections', $row);
        Response::json(CaseConvert::camelize(Db::findById('catalog_sections', $row['id'])));
    }

    public function update(Request $req): void
    {
        $id = $req->param('id');
        Db::updateById('catalog_sections', $id, $this->toRow($req->body));
        $row = Db::findById('catalog_sections', $id);
        if ($row === null) throw new ApiException('Not found', 404);
        Response::json(CaseConvert::camelize($row));
    }

    public function destroy(Request $req): void
    {
        Db::deleteById('catalog_sections', $req->param('id'));
        Response::json(['ok' => true]);
    }
}
