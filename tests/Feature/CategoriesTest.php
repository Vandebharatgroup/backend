<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class CategoriesTest extends TestCase
{
    public function test_creates_updates_and_deletes_a_category(): void
    {
        $created = Api::post('/api/categories', ['name' => 'Smartphones']);
        $this->assertSame(200, $created['status']);
        $this->assertSame('Smartphones', $created['body']['name']);
        $id = $created['body']['id'];

        $list = Api::get('/api/categories');
        $this->assertSame(200, $list['status']);
        $this->assertCount(1, $list['body']);

        $updated = Api::put("/api/categories/$id", ['name' => 'Mobile Phones']);
        $this->assertSame(200, $updated['status']);
        $this->assertSame('Mobile Phones', $updated['body']['name']);

        $deleted = Api::delete("/api/categories/$id");
        $this->assertSame(200, $deleted['status']);
        $this->assertTrue($deleted['body']['ok']);

        $listAfter = Api::get('/api/categories');
        $this->assertCount(0, $listAfter['body']);
    }

    public function test_rejects_a_duplicate_category_name(): void
    {
        Api::post('/api/categories', ['name' => 'Accessories']);
        $second = Api::post('/api/categories', ['name' => 'Accessories']);
        $this->assertSame(400, $second['status']);
        $this->assertArrayHasKey('error', $second['body']);
    }
}
