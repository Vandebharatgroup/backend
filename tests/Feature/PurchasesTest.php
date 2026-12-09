<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class PurchasesTest extends TestCase
{
    public function test_creates_a_purchase_increases_stock_and_records_payment(): void
    {
        $supplier = Api::post('/api/suppliers', ['name' => 'Acme'])['body'];
        $product = Api::post('/api/products', ['name' => 'Charger', 'purchasePrice' => 100, 'gstRate' => 18])['body'];

        $purchase = Api::post('/api/purchases', [
            'supplierId' => $supplier['id'],
            'items' => [['productId' => $product['id'], 'qty' => 10, 'rate' => 100]],
            'amountPaid' => 1180,
        ]);

        $this->assertSame(200, $purchase['status']);
        $this->assertSame('Acme', $purchase['body']['supplierName']);
        $this->assertSame('PUR-501', $purchase['body']['invoiceNo']);
        $this->assertEqualsWithDelta(1000.0, (float) $purchase['body']['subtotal'], 0.01);
        $this->assertEqualsWithDelta(180.0, (float) $purchase['body']['gst'], 0.01);
        $this->assertEqualsWithDelta(1180.0, (float) $purchase['body']['total'], 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $purchase['body']['remaining'], 0.01);
        $this->assertCount(1, $purchase['body']['items']);

        $products = Api::get('/api/products')['body'];
        $this->assertEqualsWithDelta(10.0, (float) $products[0]['currentStock'], 0.01);

        $payments = Api::get('/api/payments')['body'];
        $this->assertCount(1, $payments);
        $this->assertSame('payment_out', $payments[0]['type']);
    }

    public function test_rejects_a_purchase_for_an_unknown_supplier(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger'])['body'];
        $result = Api::post('/api/purchases', [
            'supplierId' => '00000000-0000-0000-0000-000000000000',
            'items' => [['productId' => $product['id'], 'qty' => 1, 'rate' => 10]],
        ]);
        $this->assertSame(400, $result['status']);
        $this->assertSame('Supplier not found', $result['body']['error']);
    }
}
