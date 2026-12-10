<?php

namespace App\Modules\Settings;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;
use App\Support\Db;

class SettingsController
{
    public function show(Request $req): void
    {
        Response::json(CaseConvert::camelize(Db::one('SELECT * FROM settings WHERE id = 1')));
    }

    public function update(Request $req): void
    {
        $b = $req->body;
        Db::updateById('settings', '1', [
            'business_name' => $b['businessName'] ?? null,
            'address' => $b['address'] ?? null,
            'phone' => $b['phone'] ?? null,
            'email' => $b['email'] ?? null,
            'gstin' => $b['gstin'] ?? null,
            'state' => $b['state'] ?? null,
            'invoice_prefix' => $b['invoicePrefix'] ?? null,
            'currency' => $b['currency'] ?? null,
            'timezone' => $b['timezone'] ?? null,
            'financial_year_start' => $b['financialYearStart'] ?? null,
            'date_format' => $b['dateFormat'] ?? null,
            'theme' => $b['theme'] ?? null,
        ]);
        Response::json(CaseConvert::camelize(Db::one('SELECT * FROM settings WHERE id = 1')));
    }
}
