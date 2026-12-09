<?php

namespace Tests\Feature;

use Tests\Support\Api;
use Tests\Support\CatalogAuthSeed;
use Tests\TestCase;

class CatalogSettingsTest extends TestCase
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
        $path = sys_get_temp_dir() . '/catalog-settings-test-' . bin2hex(random_bytes(4)) . '.png';
        file_put_contents($path, base64_decode(self::TINY_PNG_B64));
        return $path;
    }

    public function test_settings_are_publicly_readable_without_a_token(): void
    {
        $res = Api::get('/api/catalog/settings');
        $this->assertSame(200, $res['status']);
        $this->assertSame('', $res['body']['shopName']);
    }

    public function test_updating_settings_requires_auth(): void
    {
        $res = Api::postMultipart('/api/catalog/settings', ['shopName' => 'Vande Bharat Mobiles'], [], 'PUT');
        $this->assertSame(401, $res['status']);
    }

    public function test_updates_text_fields_and_uploads_hero_and_logo_images(): void
    {
        $headers = $this->authHeader();
        $hero = $this->tinyPngPath();
        $logo = $this->tinyPngPath();

        $updated = Api::postMultipart('/api/catalog/settings', [
            'shopName' => 'Vande Bharat Mobiles',
            'tagline' => 'Trusted since 2010',
            'phone' => '9999999999',
        ], ['heroImage' => $hero, 'logoImage' => $logo], 'PUT', $headers);

        $this->assertSame(200, $updated['status']);
        $this->assertSame('Vande Bharat Mobiles', $updated['body']['shopName']);
        $this->assertSame('Trusted since 2010', $updated['body']['tagline']);
        $this->assertStringStartsWith('/uploads/catalog/', $updated['body']['heroImagePath']);
        $this->assertStringStartsWith('/uploads/catalog/', $updated['body']['logoPath']);

        @unlink($hero);
        @unlink($logo);
    }

    public function test_deletes_hero_image_and_logo_independently(): void
    {
        $headers = $this->authHeader();
        $hero = $this->tinyPngPath();
        $logo = $this->tinyPngPath();

        Api::postMultipart('/api/catalog/settings', ['shopName' => 'Shop'], ['heroImage' => $hero, 'logoImage' => $logo], 'PUT', $headers);

        $afterHeroDelete = Api::delete('/api/catalog/settings/hero-image', $headers);
        $this->assertSame(200, $afterHeroDelete['status']);
        $this->assertNull($afterHeroDelete['body']['heroImagePath']);
        $this->assertStringStartsWith('/uploads/catalog/', $afterHeroDelete['body']['logoPath']);

        $afterLogoDelete = Api::delete('/api/catalog/settings/logo', $headers);
        $this->assertSame(200, $afterLogoDelete['status']);
        $this->assertNull($afterLogoDelete['body']['logoPath']);

        @unlink($hero);
        @unlink($logo);
    }

    public function test_deleting_images_requires_auth(): void
    {
        $res = Api::delete('/api/catalog/settings/hero-image');
        $this->assertSame(401, $res['status']);
    }
}
