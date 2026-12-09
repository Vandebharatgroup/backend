<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class CustomersTest extends TestCase
{
    public function test_creates_a_customer_exposing_group_not_group_name(): void
    {
        $created = Api::post('/api/customers', ['name' => 'Walk-in Customer', 'group' => 'Wholesale']);
        $this->assertSame(200, $created['status']);
        $this->assertSame('Wholesale', $created['body']['group']);
        $this->assertArrayNotHasKey('groupName', $created['body']);
    }

    public function test_defaults_group_to_retail(): void
    {
        $created = Api::post('/api/customers', ['name' => 'Jane']);
        $this->assertSame('Retail', $created['body']['group']);
    }

    public function test_updates_and_deletes_a_customer(): void
    {
        $created = Api::post('/api/customers', ['name' => 'Jane']);
        $id = $created['body']['id'];

        $updated = Api::put("/api/customers/$id", ['name' => 'Jane Doe', 'group' => 'VIP']);
        $this->assertSame('Jane Doe', $updated['body']['name']);
        $this->assertSame('VIP', $updated['body']['group']);

        $deleted = Api::delete("/api/customers/$id");
        $this->assertTrue($deleted['body']['ok']);
    }
}
