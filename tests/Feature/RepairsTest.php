<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class RepairsTest extends TestCase
{
    public function test_creates_a_repair_updates_status_and_adds_a_part(): void
    {
        $customer = Api::post('/api/customers', ['name' => 'Jane', 'phone' => '999', 'email' => 'jane@example.com'])['body'];
        $product = Api::post('/api/products', ['name' => 'Screen', 'purchasePrice' => 500])['body'];
        Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => 5, 'reason' => 'stock-in']);

        $repair = Api::post('/api/repairs', [
            'customerId' => $customer['id'], 'brand' => 'Apple', 'model' => 'iPhone 12',
            'reportedProblem' => 'Cracked screen', 'serviceCharge' => 1000, 'advancePayment' => 200,
        ]);

        $this->assertSame(200, $repair['status']);
        $this->assertSame('REP-2001', $repair['body']['repairId']);
        $this->assertSame('Jane', $repair['body']['customerName']);
        $this->assertSame(800.0, (float) $repair['body']['remainingPayment']);
        $id = $repair['body']['id'];

        $updated = Api::put("/api/repairs/$id", ['status' => 'Diagnosing']);
        $this->assertSame('Diagnosing', $updated['body']['status']);

        $withPart = Api::post("/api/repairs/$id/parts", ['productId' => $product['id'], 'qty' => 1]);
        $this->assertSame(200, $withPart['status']);
        $this->assertEqualsWithDelta(1500.0, (float) $withPart['body']['finalCost'], 0.01); // 1000 service + 500 part
        $this->assertCount(1, $withPart['body']['partsUsed']);

        $products = Api::get('/api/products')['body'];
        $this->assertEqualsWithDelta(4.0, (float) $products[0]['currentStock'], 0.01);

        $delivered = Api::put("/api/repairs/$id", ['status' => 'Delivered']);
        $this->assertSame('Delivered', $delivered['body']['status']);
        $this->assertNotNull($delivered['body']['actualDeliveryDate']);
    }
}
