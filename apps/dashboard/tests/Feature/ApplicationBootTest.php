<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApplicationBootTest extends TestCase
{
    public function test_dashboard_application_boots(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('LacLong Dashboard');
    }
}
