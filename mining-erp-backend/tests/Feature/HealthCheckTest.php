<?php

namespace Tests\Feature;

use Tests\TestCase;

final class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_expected_payload(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'service' => 'mining-erp-backend',
            ]);
    }

    public function test_health_endpoint_returns_a_request_id_header(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertHeader('X-Request-Id');
    }

    public function test_health_endpoint_preserves_incoming_request_id(): void
    {
        $response = $this->withHeaders([
            'X-Request-Id' => 'mineos-health-check-1234',
        ])->getJson('/api/v1/health');

        $response->assertHeader('X-Request-Id', 'mineos-health-check-1234');
    }
}
