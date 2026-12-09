<?php

namespace App\Modules\CatalogSettings;

use App\Core\Request;
use App\Core\Response;
use App\Support\CaseConvert;
use App\Support\Db;
use App\Support\ImageUpload;

class CatalogSettingsController
{
    public function show(Request $req): void
    {
        Response::json(CaseConvert::camelize(Db::one('SELECT * FROM catalog_settings WHERE id = 1')));
    }

    public function update(Request $req): void
    {
        $b = $req->body;
        $current = Db::one('SELECT * FROM catalog_settings WHERE id = 1');

        $heroImagePath = null;
        if (isset($req->files['heroImage']) && ($req->files['heroImage']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $heroImagePath = ImageUpload::store($req->files['heroImage']);
        }
        $logoImagePath = null;
        if (isset($req->files['logoImage']) && ($req->files['logoImage']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $logoImagePath = ImageUpload::store($req->files['logoImage']);
        }

        $data = [
            'shop_name' => $b['shopName'] ?? $current['shop_name'],
            'tagline' => $b['tagline'] ?? $current['tagline'],
            'hero_heading' => $b['heroHeading'] ?? $current['hero_heading'],
            'hero_subheading' => $b['heroSubheading'] ?? $current['hero_subheading'],
            'about_text' => $b['aboutText'] ?? $current['about_text'],
            'phone' => $b['phone'] ?? $current['phone'],
            'whatsapp' => $b['whatsapp'] ?? $current['whatsapp'],
            'email' => $b['email'] ?? $current['email'],
            'address' => $b['address'] ?? $current['address'],
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        if ($heroImagePath !== null) $data['hero_image_path'] = $heroImagePath;
        if ($logoImagePath !== null) $data['logo_path'] = $logoImagePath;

        Db::updateById('catalog_settings', '1', $data);

        if ($heroImagePath !== null && $current['hero_image_path'] && $current['hero_image_path'] !== $heroImagePath) {
            ImageUpload::delete($current['hero_image_path']);
        }
        if ($logoImagePath !== null && $current['logo_path'] && $current['logo_path'] !== $logoImagePath) {
            ImageUpload::delete($current['logo_path']);
        }

        Response::json(CaseConvert::camelize(Db::one('SELECT * FROM catalog_settings WHERE id = 1')));
    }

    public function deleteHeroImage(Request $req): void
    {
        $current = Db::one('SELECT * FROM catalog_settings WHERE id = 1');
        Db::updateById('catalog_settings', '1', ['hero_image_path' => null, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        if ($current['hero_image_path'] ?? null) ImageUpload::delete($current['hero_image_path']);
        Response::json(CaseConvert::camelize(Db::one('SELECT * FROM catalog_settings WHERE id = 1')));
    }

    public function deleteLogo(Request $req): void
    {
        $current = Db::one('SELECT * FROM catalog_settings WHERE id = 1');
        Db::updateById('catalog_settings', '1', ['logo_path' => null, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        if ($current['logo_path'] ?? null) ImageUpload::delete($current['logo_path']);
        Response::json(CaseConvert::camelize(Db::one('SELECT * FROM catalog_settings WHERE id = 1')));
    }
}
