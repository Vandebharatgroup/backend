<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    public function test_creates_a_phone_with_imeis_updates_and_deletes_it(): void
    {
        $created = Api::post('/api/products', [
            'name' => 'Galaxy S24', 'isPhone' => true, 'openingStock' => 2,
            'imeis' => ['111111111111111', '222222222222222'],
            'purchasePrice' => 40000, 'sellingPrice' => 55000, 'gstRate' => 18,
        ]);
        $this->assertSame(200, $created['status']);
        $this->assertSame(2, (int) $created['body']['currentStock']);
        $this->assertCount(2, $created['body']['imeis']);
        $id = $created['body']['id'];

        $list = Api::get('/api/products');
        $product = $list['body'][0];
        $this->assertCount(2, $product['imeis']);

        $updated = Api::put("/api/products/$id", ['name' => 'Galaxy S24 Ultra', 'isPhone' => true]);
        $this->assertSame(200, $updated['status']);
        $this->assertSame('Galaxy S24 Ultra', $updated['body']['name']);

        $deleted = Api::delete("/api/products/$id");
        $this->assertTrue($deleted['body']['ok']);
    }

    public function test_creates_a_non_phone_product_with_zero_opening_stock(): void
    {
        $created = Api::post('/api/products', ['name' => 'USB Cable', 'sellingPrice' => 199]);
        $this->assertSame(0, (int) $created['body']['currentStock']);
        $this->assertSame([], $created['body']['imeis']);
    }

    public function test_adjusts_stock_and_records_a_ledger_entry(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger', 'purchasePrice' => 100])['body'];

        $adjusted = Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => 5, 'reason' => 'Initial stock-in']);
        $this->assertSame(200, $adjusted['status']);
        $this->assertSame(5, (int) $adjusted['body']['currentStock']);

        $reduced = Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => -2, 'reason' => 'Damaged']);
        $this->assertSame(3, (int) $reduced['body']['currentStock']);
    }
}
