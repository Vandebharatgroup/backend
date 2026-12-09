<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class DeliveryChallansTest extends TestCase
{
    public function test_creates_a_challan_from_a_sale_and_deletes_it(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger'])['body'];
        Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => 5, 'reason' => 'stock-in']);
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];
        $sale = Api::post('/api/sales', [
            'customerId' => $customer['id'], 'items' => [['productId' => $product['id'], 'qty' => 1, 'rate' => 150]],
        ])['body'];

        $challan = Api::post('/api/delivery-challans', ['saleId' => $sale['id'], 'vehicleNo' => 'DL1AB1234']);
        $this->assertSame(200, $challan['status']);
        $this->assertSame('DC-1', $challan['body']['challanNo']);
        $this->assertSame($sale['invoiceNo'], $challan['body']['invoiceNo']);
        $this->assertSame('Jane', $challan['body']['customerName']);
        $this->assertCount(1, $challan['body']['items']);

        $deleted = Api::delete("/api/delivery-challans/{$challan['body']['id']}");
        $this->assertTrue($deleted['body']['ok']);
    }
}
