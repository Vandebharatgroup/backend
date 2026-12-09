<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_gets_and_updates_the_single_settings_row(): void
    {
        $initial = Api::get('/api/settings');
        $this->assertSame(200, $initial['status']);
        $this->assertSame(1, $initial['body']['id']);

        $updated = Api::put('/api/settings', ['businessName' => 'Vande Bharat Mobiles', 'invoicePrefix' => 'VBM']);
        $this->assertSame(200, $updated['status']);
        $this->assertSame('Vande Bharat Mobiles', $updated['body']['businessName']);
        $this->assertSame('VBM', $updated['body']['invoicePrefix']);
    }
}
