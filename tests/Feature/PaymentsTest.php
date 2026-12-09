<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    public function test_records_a_payment_against_a_sale_and_reduces_the_outstanding_balance(): void
    {
        $product = Api::post('/api/products', ['name' => 'Charger', 'sellingPrice' => 150])['body'];
        Api::post("/api/products/{$product['id']}/adjust-stock", ['qty' => 10, 'reason' => 'stock-in']);
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];
        $sale = Api::post('/api/sales', [
            'customerId' => $customer['id'], 'items' => [['productId' => $product['id'], 'qty' => 2, 'rate' => 150]],
            'amountPaid' => 0,
        ])['body'];

        $this->assertEqualsWithDelta((float) $sale['total'], (float) $sale['remaining'], 0.01);

        $payment = Api::post('/api/payments', [
            'partyType' => 'customer', 'partyId' => $customer['id'], 'amount' => 100,
            'method' => 'Cash', 'refType' => 'sale', 'refId' => $sale['id'],
        ]);
        $this->assertSame(200, $payment['status']);
        $this->assertSame('payment_in', $payment['body']['type']);
        $this->assertSame('Jane', $payment['body']['partyName']);

        $sales = Api::get('/api/sales')['body'];
        $this->assertEqualsWithDelta(100.0, (float) $sales[0]['amountPaid'], 0.01);
        $this->assertEqualsWithDelta((float) $sale['total'] - 100, (float) $sales[0]['remaining'], 0.01);
    }

    public function test_rejects_a_payment_for_an_unknown_party(): void
    {
        $result = Api::post('/api/payments', [
            'partyType' => 'customer', 'partyId' => '00000000-0000-0000-0000-000000000000', 'amount' => 50,
        ]);
        $this->assertSame(400, $result['status']);
        $this->assertSame('Party not found', $result['body']['error']);
    }
}
