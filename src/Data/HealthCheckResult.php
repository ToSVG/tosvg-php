<?php

declare(strict_types=1);

namespace ToSVG\Data;

/**
 * Result of health check endpoint.
 *
 * Note: The health check endpoint returns a different format than other endpoints.
 * It does NOT have a 'data' wrapper — the fields are at the root level.
 */
readonly class HealthCheckResult
{
    public function __construct(
        public bool $success,
        public string $status,
        public string $timestamp,
        public array $services,
    ) {
    }

    /**
     * Create from API response.
     * Health check response has no 'data' wrapper — parsed directly from root.
     *
     * @param array<string, mixed> $response The full API response (no data wrapper)
     */
    public static function fromResponse(array $response): self
    {
        return new self(
            success: (bool) $response['success'],
            status: $response['status'],
            timestamp: $response['timestamp'],
            services: $response['services'] ?? [],
        );
    }

    /**
     * Check if all services are healthy.
     */
    public function isHealthy(): bool
    {
        return $this->status === 'healthy';
    }
}
