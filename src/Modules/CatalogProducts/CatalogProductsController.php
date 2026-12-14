<?php

namespace App\Modules\CatalogProducts;

use App\Core\Request;
use App\Core\Response;
use App\Support\ApiException;
use App\Support\CaseConvert;
use App\Support\Db;
use App\Support\ImageUpload;
use App\Support\Uuid;

class CatalogProductsController
{
    private function toRow(array $b, ?string $imagePath): array
    {
        $row = [
            'section_id' => (!isset($b['sectionId']) || $b['sectionId'] === '' || $b['sectionId'] === null) ? null : $b['sectionId'],
            'name' => $b['name'] ?? null,
            'description' => $b['description'] ?? null,
            'price' => (!isset($b['price']) || $b['price'] === '' || $b['price'] === null) ? null : (float) $b['price'],
            'in_stock' => ($b['inStock'] ?? null) === 'false' || ($b['inStock'] ?? null) === false ? 0 : 1,
            'visible' => ($b['visible'] ?? null) === 'false' || ($b['visible'] ?? null) === false ? 0 : 1,
            'sort_order' => !empty($b['sortOrder']) ? (int) $b['sortOrder'] : 0,
            'on_sale' => (($b['onSale'] ?? null) === 'true' || ($b['onSale'] ?? null) === true) ? 1 : 0,
            'sale_price' => (!isset($b['salePrice']) || $b['salePrice'] === '' || $b['salePrice'] === null) ? null : (float) $b['salePrice'],
            'tag' => $b['tag'] ?? null,
        ];
        if ($imagePath) {
            $row['image_path'] = $imagePath;
        } elseif (($b['removeImage'] ?? null) === 'true') {
            $row['image_path'] = null;
        }
        return $row;
    }

    public function index(Request $req): void
    {
        Response::json(CaseConvert::camelize(Db::all('SELECT * FROM catalog_products ORDER BY sort_order ASC')));
    }

    public function store(Request $req): void
    {
        $imagePath = isset($req->files['image']) ? ImageUpload::store($req->files['image']) : null;
        $row = $this->toRow($req->body, $imagePath);
        $row['id'] = Uuid::v4();
        $row['created_at'] = gmdate('Y-m-d H:i:s');
        Db::insert('catalog_products', $row);
        Response::json(CaseConvert::camelize(Db::findById('catalog_products', $row['id'])));
    }

    public function update(Request $req): void
    {
        $id = $req->param('id');
        $imagePath = isset($req->files['image']) ? ImageUpload::store($req->files['image']) : null;
        $removingImage = $imagePath === null && ($req->body['removeImage'] ?? null) === 'true';

        $previous = ($imagePath !== null || $removingImage) ? Db::findById('catalog_products', $id) : null;

        Db::updateById('catalog_products', $id, $this->toRow($req->body, $imagePath));
        $row = Db::findById('catalog_products', $id);
        if ($row === null) throw new ApiException('Not found', 404);

        if ($previous !== null && $previous['image_path'] && $previous['image_path'] !== $imagePath) {
            ImageUpload::delete($previous['image_path']);
        }

        Response::json(CaseConvert::camelize($row));
    }

    public function destroy(Request $req): void
    {
        $existing = Db::findById('catalog_products', $req->param('id'));
        Db::deleteById('catalog_products', $req->param('id'));
        if ($existing && $existing['image_path']) ImageUpload::delete($existing['image_path']);
        Response::json(['ok' => true]);
    }
}
