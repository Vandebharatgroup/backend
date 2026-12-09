<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class SuppliersTest extends TestCase
{
    public function test_creates_updates_and_deletes_a_supplier(): void
    {
        $created = Api::post('/api/suppliers', ['name' => 'Acme Distributors', 'phone' => '9999999999']);
        $this->assertSame(200, $created['status']);
        $id = $created['body']['id'];
        $this->assertSame('Acme Distributors', $created['body']['name']);
        $this->assertSame('9999999999', $created['body']['phone']);

        $updated = Api::put("/api/suppliers/$id", ['name' => 'Acme Distributors Pvt Ltd']);
        $this->assertSame('Acme Distributors Pvt Ltd', $updated['body']['name']);

        $deleted = Api::delete("/api/suppliers/$id");
        $this->assertTrue($deleted['body']['ok']);
    }
}
