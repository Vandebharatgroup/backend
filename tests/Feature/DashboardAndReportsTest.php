<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    private function seedOneSale(): array
    {
        $supplier = Api::post('/api/suppliers', ['name' => 'Acme'])['body'];
        $product = Api::post('/api/products', ['name' => 'Charger', 'purchasePrice' => 100, 'gstRate' => 18])['body'];
        Api::post('/api/purchases', ['supplierId' => $supplier['id'], 'items' => [['productId' => $product['id'], 'qty' => 10, 'rate' => 100]]]);
        $customer = Api::post('/api/customers', ['name' => 'Jane'])['body'];
        $sale = Api::post('/api/sales', ['customerId' => $customer['id'], 'items' => [['productId' => $product['id'], 'qty' => 2, 'rate' => 150]]])['body'];
        return ['product' => $product, 'sale' => $sale];
    }

    public function test_dashboard_reflects_todays_sales_and_core_metrics(): void
    {
        $this->seedOneSale();
        $dashboard = Api::get('/api/dashboard');

        $this->assertSame(200, $dashboard['status']);
        $this->assertEqualsWithDelta(354.0, (float) $dashboard['body']['todaySales'], 0.01);
        $this->assertEqualsWithDelta(354.0, (float) $dashboard['body']['totalSales'], 0.01);
        $this->assertCount(14, $dashboard['body']['dailySales']);
    }

    public function test_sales_report_excludes_returns_and_gst_report_sums_correctly(): void
    {
        $seeded = $this->seedOneSale();
        Api::post("/api/sales/{$seeded['sale']['id']}/return");

        $salesReport = Api::get('/api/reports/sales')['body'];
        $this->assertCount(1, $salesReport); // the return (status=return) is excluded

        $gst = Api::get('/api/reports/gst')['body'];
        $this->assertEqualsWithDelta(54.0, (float) $gst['totalGst'], 0.01);
    }

    public function test_stock_report_includes_category_name(): void
    {
        $category = Api::post('/api/categories', ['name' => 'Accessories'])['body'];
        Api::post('/api/products', ['name' => 'Charger', 'categoryId' => $category['id'], 'purchasePrice' => 100]);

        $stock = Api::get('/api/reports/stock')['body'];
        $this->assertCount(1, $stock);
        $this->assertSame('Accessories', $stock[0]['category']);
    }

    public function test_comparison_report_has_month_and_year_sections(): void
    {
        $this->seedOneSale();
        $comparison = Api::get('/api/reports/comparison');
        $this->assertSame(200, $comparison['status']);
        $this->assertArrayHasKey('month', $comparison['body']);
        $this->assertArrayHasKey('year', $comparison['body']);
        $this->assertArrayHasKey('growth', $comparison['body']['month']);
    }
}
