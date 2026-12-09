<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class SalesOrdersTest extends TestCase
{
    public function test_creates_a_sales_order_and_converts_it_to_a_sale(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger', 'gstRate' => 18])['body'];
        Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => 10, 'reason' => 'stock-in']);
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];

        $order = Api::post('/api/sales-orders', [
            'customerId' => $customer['id'],
            'items' => [['productId' => $product['id'], 'qty' => 2, 'rate' => 150]],
        ]);

        $this->assertSame(200, $order['status']);
        $this->assertSame('SO-1', $order['body']['orderNo']);
        $id = $order['body']['id'];

        $converted = Api::post("/api/sales-orders/$id/convert");
        $this->assertSame(200, $converted['status']);
        $this->assertSame('converted', $converted['body']['order']['status']);
    }

    public function test_updates_status_and_deletes_a_sales_order(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger'])['body'];
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];
        $order = Api::post('/api/sales-orders', [
            'customerId' => $customer['id'], 'items' => [['productId' => $product['id'], 'qty' => 1, 'rate' => 150]],
        ])['body'];

        $updated = Api::put("/api/sales-orders/{$order['id']}", ['status' => 'open']);
        $this->assertSame('open', $updated['body']['status']);

        $deleted = Api::delete("/api/sales-orders/{$order['id']}");
        $this->assertTrue($deleted['body']['ok']);
    }
}
