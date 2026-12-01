<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety net for every test: no real network call can ever leave the test
     * suite, and the developer's real GHL credentials from .env are not used.
     * Tests that need GHL call configureGhl() and fake the endpoints they use.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config(['ghl.api_key' => null, 'ghl.location_id' => null]);
    }
}
