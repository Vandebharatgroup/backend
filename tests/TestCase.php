<?php

namespace Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use Tests\Support\Api;
use Tests\Support\CatalogAuthSeed;
use Tests\Support\DbReset;

abstract class TestCase extends BaseTestCase
{
    // Every ERP endpoint now requires a logged-in admin (see Security audit
    // finding #1 - previously none of them did). Rather than threading an
    // auth header through every single Api:: call in every ERP test, Api::
    // auto-attaches a valid token whenever a call doesn't supply its own
    // headers (see Tests\Support\Api::mergeHeaders). The catalog test classes,
    // which deliberately exercise both authenticated and unauthenticated
    // requests in the same file, already build their own headers explicitly
    // per call and opt out of this by setting $autoAuth = false.
    protected bool $autoAuth = true;

    protected function setUp(): void
    {
        parent::setUp();
        DbReset::truncateAll();
        Api::$autoAuthHeaders = $this->autoAuth
            ? ['Authorization: Bearer ' . CatalogAuthSeed::tokenFor(CatalogAuthSeed::createAdmin())]
            : [];
    }
}
