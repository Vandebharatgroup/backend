<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class ExpensesTest extends TestCase
{
    public function test_creates_and_deletes_an_expense(): void
    {
        $created = Api::post('/api/expenses', ['name' => 'Electricity Bill', 'category' => 'Utilities', 'amount' => 2500]);
        $this->assertSame(200, $created['status']);
        $this->assertSame('Electricity Bill', $created['body']['name']);
        $this->assertNotNull($created['body']['date']);

        $deleted = Api::delete("/api/expenses/{$created['body']['id']}");
        $this->assertTrue($deleted['body']['ok']);
    }

    public function test_creates_an_other_income_entry(): void
    {
        $created = Api::post('/api/otherIncome', ['name' => 'Commission', 'category' => 'Misc', 'amount' => 500]);
        $this->assertSame(200, $created['status']);
        $this->assertSame('Commission', $created['body']['name']);
    }
}
