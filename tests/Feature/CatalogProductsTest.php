<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\Support\CatalogAuthSeed;
use Tests\TestCase;

class CatalogProductsTest extends TestCase
{
    protected bool $autoAuth = false;

    private const TINY_PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private function authHeader(): array
    {
        $admin = CatalogAuthSeed::createAdmin();
        return ['Authorization: Bearer ' . CatalogAuthSeed::tokenFor($admin)];
    }

    private function tinyPngPath(): string
    {
        $path = sys_get_temp_dir() . '/catalog-test-' . bin2hex(random_bytes(4)) . '.png';
        file_put_contents($path, base64_decode(self::TINY_PNG_B64));
        return $path;
    }

    public function test_products_are_publicly_readable_without_a_token(): void
    {
        $res = Api::get('/api/catalog/products');
        $this->assertSame(200, $res['status']);
        $this->assertSame([], $res['body']);
    }

    public function test_creating_a_product_requires_auth(): void
    {
        $res = Api::postMultipart('/api/catalog/products', ['name' => 'Phone Case']);
        $this->assertSame(401, $res['status']);
    }

    public function test_creates_a_product_with_an_uploaded_image(): void
    {
        $headers = $this->authHeader();
        $imagePath = $this->tinyPngPath();

        $created = Api::postMultipart('/api/catalog/products', [
            'name' => 'Phone Case',
            'description' => 'Protective case',
            'price' => '299',
            'onSale' => 'true',
            'salePrice' => '249',
        ], ['image' => $imagePath], 'POST', $headers);

        $this->assertSame(200, $created['status']);
        $this->assertSame('Phone Case', $created['body']['name']);
        $this->assertSame(1, (int) $created['body']['onSale']);
        $this->assertNotEmpty($created['body']['imagePath']);
        $this->assertStringStartsWith('/uploads/catalog/', $created['body']['imagePath']);

        @unlink($imagePath);
    }

    public function test_updates_a_product_and_replaces_its_image(): void
    {
        $headers = $this->authHeader();
        $firstImage = $this->tinyPngPath();

        $created = Api::postMultipart('/api/catalog/products', ['name' => 'Charger'], ['image' => $firstImage], 'POST', $headers);
        $id = $created['body']['id'];
        $firstPath = $created['body']['imagePath'];

        $secondImage = $this->tinyPngPath();
        $updated = Api::postMultipart("/api/catalog/products/$id", ['name' => 'Fast Charger'], ['image' => $secondImage], 'PUT', $headers);

        $this->assertSame(200, $updated['status']);
        $this->assertSame('Fast Charger', $updated['body']['name']);
        $this->assertNotEquals($firstPath, $updated['body']['imagePath']);

        @unlink($firstImage);
        @unlink($secondImage);
    }

    public function test_deletes_a_product(): void
    {
        $headers = $this->authHeader();
        $created = Api::postMultipart('/api/catalog/products', ['name' => 'Earphones'], [], 'POST', $headers);
        $id = $created['body']['id'];

        $deleted = Api::delete("/api/catalog/products/$id", $headers);
        $this->assertSame(200, $deleted['status']);
        $this->assertTrue($deleted['body']['ok']);

        $listed = Api::get('/api/catalog/products');
        $this->assertCount(0, $listed['body']);
    }
}
