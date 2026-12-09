<?php

namespace App\Modules\CatalogBootstrap;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;
use App\Support\Db;

class CatalogBootstrapController
{
    public function show(Request $req): void
    {
        Response::json([
            'settings' => CaseConvert::camelize(Db::one('SELECT * FROM catalog_settings WHERE id = 1')),
            'sections' => CaseConvert::camelize(Db::all('SELECT * FROM catalog_sections ORDER BY sort_order ASC')),
            'products' => CaseConvert::camelize(Db::all('SELECT * FROM catalog_products ORDER BY sort_order ASC')),
        ]);
    }
}
