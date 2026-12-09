<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class EstimatesTest extends TestCase
{
    public function test_creates_an_estimate_and_converts_it_to_a_sale(): void
    {
        $supplier = Api::post('/api/suppliers', ['name' => 'Acme'])['body'];
        $product = Api::post('/api/products', ['name' => 'Charger', 'gstRate' => 18])['body'];
        Api::post('/api/purchases', ['supplierId' => $supplier['id'], 'items' => [['productId' => $product['id'], 'qty' => 10, 'rate' => 100]]]);
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];

        $estimate = Api::post('/api/estimates', [
            'customerId' => $customer['id'],
            'items' => [['productId' => $product['id'], 'qty' => 2, 'rate' => 150]],
        ]);

        $this->assertSame(200, $estimate['status']);
        $this->assertSame('EST-1', $estimate['body']['estimateNo']);
        $this->assertSame('pending', $estimate['body']['status']);
        $id = $estimate['body']['id'];

        $converted = Api::post("/api/estimates/$id/convert");
        $this->assertSame(200, $converted['status']);
        $this->assertSame('converted', $converted['body']['estimate']['status']);
        $this->assertNotNull($converted['body']['sale']['id']);

        $products = Api::get('/api/products')['body'];
        $this->assertEqualsWithDelta(8.0, (float) $products[0]['currentStock'], 0.01);
    }

    public function test_rejects_converting_an_already_converted_estimate(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger'])['body'];
        Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => 10, 'reason' => 'stock-in']);
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];
        $estimate = Api::post('/api/estimates', [
            'customerId' => $customer['id'], 'items' => [['productId' => $product['id'], 'qty' => 1, 'rate' => 150]],
        ])['body'];

        Api::post("/api/estimates/{$estimate['id']}/convert");
        $second = Api::post("/api/estimates/{$estimate['id']}/convert");
        $this->assertSame(400, $second['status']);
        $this->assertSame('Already converted', $second['body']['error']);
    }

    public function test_deletes_an_estimate(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger'])['body'];
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];
        $estimate = Api::post('/api/estimates', [
            'customerId' => $customer['id'], 'items' => [['productId' => $product['id'], 'qty' => 1, 'rate' => 150]],
        ])['body'];

        $deleted = Api::delete("/api/estimates/{$estimate['id']}");
        $this->assertTrue($deleted['body']['ok']);
    }
}
