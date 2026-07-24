<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_dashboard_status(): void
    {
        $response = $this->getJson('/health');

        $response->assertOk()->assertJson([
            'status' => 'ok',
            'service' => 'laclong-dashboard',
        ]);
    }
}
