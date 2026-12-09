<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\Support\CatalogAuthSeed;
use Tests\TestCase;

class CatalogBootstrapTest extends TestCase
{
    protected bool $autoAuth = false;

    public function test_returns_empty_but_well_shaped_bootstrap_data_for_a_fresh_shop(): void
    {
        $res = Api::get('/api/catalog/bootstrap');
        $this->assertSame(200, $res['status']);
        $this->assertArrayHasKey('settings', $res['body']);
        $this->assertArrayHasKey('sections', $res['body']);
        $this->assertArrayHasKey('products', $res['body']);
        $this->assertSame('', $res['body']['settings']['shopName']);
        $this->assertSame([], $res['body']['sections']);
        $this->assertSame([], $res['body']['products']);
    }

    public function test_combines_settings_sections_and_products_in_one_response(): void
    {
        $admin = CatalogAuthSeed::createAdmin();
        $headers = ['Authorization: Bearer ' . CatalogAuthSeed::tokenFor($admin)];

        Api::postMultipart('/api/catalog/settings', ['shopName' => 'Vande Bharat Mobiles'], [], 'PUT', $headers);
        Api::post('/api/catalog/sections', ['title' => 'Featured', 'sortOrder' => 1], $headers);
        Api::postMultipart('/api/catalog/products', ['name' => 'Charger', 'price' => '199'], [], 'POST', $headers);

        $res = Api::get('/api/catalog/bootstrap');
        $this->assertSame(200, $res['status']);
        $this->assertSame('Vande Bharat Mobiles', $res['body']['settings']['shopName']);
        $this->assertCount(1, $res['body']['sections']);
        $this->assertSame('Featured', $res['body']['sections'][0]['title']);
        $this->assertCount(1, $res['body']['products']);
        $this->assertSame('Charger', $res['body']['products'][0]['name']);
    }
}
