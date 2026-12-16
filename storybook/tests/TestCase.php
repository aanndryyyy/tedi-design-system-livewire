<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real service. RegisterSearch turns any failure,
        // a stray request included, into samples, so tests that expect the
        // fallback also count the requests sent.
        Http::preventStrayRequests();
    }
}
