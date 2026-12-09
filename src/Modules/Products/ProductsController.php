<?php

namespace App\Modules\Products;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;

class ProductsController
{
    public function index(Request $req): void
    {
        $rows = ProductsService::listProducts();
        Response::json(array_map(function ($row) {
            $imeis = $row['imeis'];
            unset($row['imeis']);
            $c = CaseConvert::camelize($row);
            $c['imeis'] = $imeis;
            return $c;
        }, $rows));
    }

    public function store(Request $req): void
    {
        $product = ProductsService::createProduct($req->body);
        $imeis = $product['imeis'] ?? [];
        unset($product['imeis']);
        $c = CaseConvert::camelize($product);
        $c['imeis'] = $imeis;
        Response::json($c);
    }

    public function update(Request $req): void
    {
        $product = ProductsService::updateProduct($req->param('id'), $req->body);
        Response::json(CaseConvert::camelize($product));
    }

    public function destroy(Request $req): void
    {
        ProductsService::deleteProduct($req->param('id'));
        Response::json(['ok' => true]);
    }

    public function adjustStock(Request $req): void
    {
        $data = ProductsService::adjustStock($req->param('id'), (float) $req->input('qty'), (string) $req->input('reason', ''));
        Response::json(CaseConvert::camelize($data));
    }
}
