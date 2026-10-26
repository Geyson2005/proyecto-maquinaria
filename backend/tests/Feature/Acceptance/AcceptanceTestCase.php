<?php

namespace Tests\Feature\Acceptance;

use Tests\TestCase;

abstract class AcceptanceTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['127.0.0.1:5173']]);
        $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5173',
            'Referer' => 'http://127.0.0.1:5173/',
            'Accept' => 'application/json',
        ]);
    }
}
