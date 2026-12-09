<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class ReferenceDataTest extends TestCase
{
    public function test_cash_bank_accounts_crud(): void
    {
        $created = Api::post('/api/cashBankAccounts', ['name' => 'Main Cash Drawer', 'type' => 'cash', 'balance' => 1000]);
        $this->assertSame(200, $created['status']);
        $this->assertSame('cash', $created['body']['type']);

        $deleted = Api::delete("/api/cashBankAccounts/{$created['body']['id']}");
        $this->assertTrue($deleted['body']['ok']);
    }

    public function test_email_templates_crud(): void
    {
        $created = Api::post('/api/emailTemplates', ['event' => 'sale_created', 'subject' => 'Your invoice', 'enabled' => true]);
        $this->assertSame(200, $created['status']);
        $this->assertSame(1, (int) $created['body']['enabled']);

        $updated = Api::put("/api/emailTemplates/{$created['body']['id']}", ['event' => 'sale_created', 'subject' => 'Your invoice', 'enabled' => false]);
        $this->assertSame(0, (int) $updated['body']['enabled']);
    }

    public function test_email_send_logs_a_failed_attempt_and_lists_it(): void
    {
        $sent = Api::post('/api/email/send', ['event' => 'sale_created', 'recipient' => 'a@b.com', 'subject' => 'Hi', 'content' => 'Body']);
        $this->assertSame(200, $sent['status']);
        $this->assertSame('failed', $sent['body']['status']);

        $logs = Api::get('/api/email/logs')['body'];
        $this->assertCount(1, $logs);
    }
}
