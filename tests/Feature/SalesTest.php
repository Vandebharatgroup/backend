<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class SalesTest extends TestCase
{
    private function stockedProduct(float $qty = 10): array
    {
        $supplier = Api::post('/api/suppliers', ['name' => 'Acme'])['body'];
        $product = Api::post('/api/products', ['name' => 'Charger', 'purchasePrice' => 100, 'sellingPrice' => 150, 'gstRate' => 18])['body'];
        Api::post('/api/purchases', [
            'supplierId' => $supplier['id'],
            'items' => [['productId' => $product['id'], 'qty' => $qty, 'rate' => 100]],
        ]);
        return $product;
    }

    public function test_creates_a_sale_deducts_stock_and_auto_generates_an_invoice_number(): void
    {
        $product = $this->stockedProduct();
        $customer = Api::post('/api/customers', ['name' => 'Walk-in'])['body'];

        $sale = Api::post('/api/sales', [
            'customerId' => $customer['id'],
            'items' => [['productId' => $product['id'], 'qty' => 2, 'rate' => 150]],
        ]);

        $this->assertSame(200, $sale['status']);
        $this->assertSame('INV-1001', $sale['body']['invoiceNo']);
        $this->assertEqualsWithDelta(300.0, (float) $sale['body']['subtotal'], 0.01);
        $this->assertEqualsWithDelta(354.0, (float) $sale['body']['total'], 0.01);
        $this->assertEqualsWithDelta(354.0, (float) $sale['body']['amountPaid'], 0.01); // defaults to full payment

        $products = Api::get('/api/products')['body'];
        $this->assertEqualsWithDelta(8.0, (float) $products[0]['currentStock'], 0.01);
    }

    public function test_rejects_a_sale_when_stock_is_insufficient(): void
    {
        $product = $this->stockedProduct(1);
        $customer = Api::post('/api/customers', ['name' => 'Walk-in'])['body'];

        $sale = Api::post('/api/sales', [
            'customerId' => $customer['id'],
            'items' => [['productId' => $product['id'], 'qty' => 5, 'rate' => 150]],
        ]);

        $this->assertSame(400, $sale['status']);
        $this->assertStringContainsString('Insufficient stock', $sale['body']['error']);

        // the failed attempt must not have touched stock
        $products = Api::get('/api/products')['body'];
        $this->assertEqualsWithDelta(1.0, (float) $products[0]['currentStock'], 0.01);
    }

    public function test_returns_a_sale_restocking_items_and_reversing_totals(): void
    {
        $product = $this->stockedProduct();
        $customer = Api::post('/api/customers', ['name' => 'Walk-in'])['body'];
        $sale = Api::post('/api/sales', [
            'customerId' => $customer['id'],
            'items' => [['productId' => $product['id'], 'qty' => 3, 'rate' => 150]],
        ])['body'];

        $return = Api::post("/api/sales/{$sale['id']}/return");
        $this->assertSame(200, $return['status']);
        $this->assertSame('return', $return['body']['status']);
        $this->assertSame('SRET-' . $sale['invoiceNo'], $return['body']['invoiceNo']);
        $this->assertEqualsWithDelta(-(float) $sale['total'], (float) $return['body']['total'], 0.01);

        $products = Api::get('/api/products')['body'];
        $this->assertEqualsWithDelta(10.0, (float) $products[0]['currentStock'], 0.01);
    }

    public function test_rejects_returning_a_return_row_itself(): void
    {
        $product = $this->stockedProduct();
        $customer = Api::post('/api/customers', ['name' => 'Walk-in'])['body'];
        $sale = Api::post('/api/sales', [
            'customerId' => $customer['id'],
            'items' => [['productId' => $product['id'], 'qty' => 1, 'rate' => 150]],
        ])['body'];

        $return = Api::post("/api/sales/{$sale['id']}/return")['body'];

        // the return row itself already has status "return", so returning it again is rejected
        $second = Api::post("/api/sales/{$return['id']}/return");
        $this->assertSame(400, $second['status']);
        $this->assertSame('Already a return', $second['body']['error']);
    }
}
