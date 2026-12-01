<?php

namespace Tests;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The test HTTP client reuses the application for multiple requests,
        // while a normal web request starts with fresh per-request Livewire state.
        app('events')->listen(RequestHandled::class, function (): void {
            app('livewire')->flushState();
        });
    }
}
