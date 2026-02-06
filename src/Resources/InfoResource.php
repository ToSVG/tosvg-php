<?php

declare(strict_types=1);

namespace ToSVG\Resources;

use ToSVG\Data\HealthCheckResult;
use ToSVG\Http\HttpClient;

class InfoResource
{
    public function __construct(
        private readonly HttpClient $httpClient,
    ) {
    }

    /**
     * Get API health status.
     * Does NOT require authentication.
     *
     * Note: Health check has a different response format — no 'data' wrapper.
     * Returns { success, status, timestamp, services } directly.
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function health(): HealthCheckResult
    {
        $response = $this->httpClient->get('health', requiresAuth: false);

        // Health check response has NO 'data' wrapper — parse from root
        return HealthCheckResult::fromResponse($response);
    }

    /**
     * Get API information (version, endpoints, rate limits).
     * Does NOT require authentication.
     *
     * @return array<string, mixed> API info
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function apiInfo(): array
    {
        $response = $this->httpClient->get('', requiresAuth: false);

        return $response['data'] ?? $response;
    }
}
