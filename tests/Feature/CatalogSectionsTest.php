<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\Support\CatalogAuthSeed;
use Tests\TestCase;

class CatalogSectionsTest extends TestCase
{
    protected bool $autoAuth = false;

    private function authHeader(): array
    {
        $admin = CatalogAuthSeed::createAdmin();
        return ['Authorization: Bearer ' . CatalogAuthSeed::tokenFor($admin)];
    }

    public function test_sections_are_publicly_readable_without_a_token(): void
    {
        $res = Api::get('/api/catalog/sections');
        $this->assertSame(200, $res['status']);
        $this->assertSame([], $res['body']);
    }

    public function test_creating_a_section_requires_auth(): void
    {
        $res = Api::post('/api/catalog/sections', ['title' => 'Featured']);
        $this->assertSame(401, $res['status']);
    }

    public function test_creates_updates_and_deletes_a_section_when_authenticated(): void
    {
        $headers = $this->authHeader();

        $created = Api::post('/api/catalog/sections', ['title' => 'Featured', 'subtitle' => 'Top picks', 'sortOrder' => 2], $headers);
        $this->assertSame(200, $created['status']);
        $this->assertSame('Featured', $created['body']['title']);
        $this->assertSame(2, (int) $created['body']['sortOrder']);
        $this->assertSame(1, (int) $created['body']['visible']);
        $id = $created['body']['id'];

        $listed = Api::get('/api/catalog/sections');
        $this->assertCount(1, $listed['body']);

        $updated = Api::put("/api/catalog/sections/$id", ['title' => 'Featured Phones', 'visible' => false], $headers);
        $this->assertSame(200, $updated['status']);
        $this->assertSame('Featured Phones', $updated['body']['title']);
        $this->assertSame(0, (int) $updated['body']['visible']);

        $deleted = Api::delete("/api/catalog/sections/$id", $headers);
        $this->assertSame(200, $deleted['status']);
        $this->assertTrue($deleted['body']['ok']);

        $listedAfter = Api::get('/api/catalog/sections');
        $this->assertCount(0, $listedAfter['body']);
    }
}
