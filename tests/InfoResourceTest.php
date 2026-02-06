<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use ToSVG\Data\HealthCheckResult;
use ToSVG\Resources\InfoResource;

class InfoResourceTest extends TestCase
{
    /**
     * Health check response has NO 'data' wrapper — parsed directly from root.
     */
    public function testHealthCheckNoDa(): void
    {
        // Health check returns { success, status, timestamp, services } — NO data wrapper!
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(200, [
                'success' => true,
                'status' => 'healthy',
                'timestamp' => '2026-02-07T12:00:00Z',
                'services' => [
                    'api' => 'operational',
                    'database' => 'operational',
                    'storage' => 'operational',
                ],
            ]),
        ]);

        $resource = new InfoResource($httpClient);
        $result = $resource->health();

        $this->assertInstanceOf(HealthCheckResult::class, $result);
        $this->assertTrue($result->success);
        $this->assertSame('healthy', $result->status);
        $this->assertSame('2026-02-07T12:00:00Z', $result->timestamp);
        $this->assertTrue($result->isHealthy());
        $this->assertArrayHasKey('api', $result->services);
        $this->assertSame('operational', $result->services['api']);
    }

    public function testHealthCheckUnhealthy(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(200, [
                'success' => true,
                'status' => 'degraded',
                'timestamp' => '2026-02-07T12:00:00Z',
                'services' => [
                    'api' => 'operational',
                    'database' => 'degraded',
                ],
            ]),
        ]);

        $resource = new InfoResource($httpClient);
        $result = $resource->health();

        $this->assertFalse($result->isHealthy());
        $this->assertSame('degraded', $result->status);
    }

    public function testHealthCheckDoesNotRequireAuth(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(200, [
                'success' => true,
                'status' => 'healthy',
                'timestamp' => '2026-02-07T12:00:00Z',
                'services' => [],
            ]),
        ]);

        $resource = new InfoResource($httpClient);
        $resource->health();

        // Verify no X-API-Key header was sent
        $request = $this->requestHistory[0]['request'];
        $this->assertFalse($request->hasHeader('X-API-Key'));
    }

    public function testApiInfoDoesNotRequireAuth(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(200, [
                'success' => true,
                'data' => [
                    'version' => '1.0.0',
                    'base_url' => 'https://tosvg.com/api/v1',
                    'endpoints' => [],
                ],
            ]),
        ]);

        $resource = new InfoResource($httpClient);
        $result = $resource->apiInfo();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('version', $result);

        // Verify no X-API-Key header was sent
        $request = $this->requestHistory[0]['request'];
        $this->assertFalse($request->hasHeader('X-API-Key'));
    }
}
