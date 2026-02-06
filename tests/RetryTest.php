<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use GuzzleHttp\Psr7\Response;
use ToSVG\Exceptions\RateLimitException;

class RetryTest extends TestCase
{
    /**
     * Test retry logic priority: body retry_after → header Retry-After → fallback 60s.
     * With body retry_after present, it should take priority.
     */
    public function testRetryUsesBodyRetryAfterFirst(): void
    {
        $httpClient = $this->createMockHttpClient([
            // First request: 429 with body retry_after
            $this->createJsonResponse(429, [
                'success' => false,
                'error_code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Rate limit exceeded',
                'retry_after' => 1,
                'limit' => 100,
                'window' => 'daily',
            ], ['Retry-After' => '30']),
            // Second request: success
            $this->createSuccessResponse(['formats' => []]),
        ], maxRetries: 1);

        // This should succeed after retry (using body retry_after = 1 second)
        $result = $httpClient->get('convert/supported-formats');

        $this->assertArrayHasKey('data', $result);
        $this->assertCount(2, $this->requestHistory);
    }

    /**
     * When body has no retry_after, header should be used.
     */
    public function testRetryUsesHeaderWhenNoBodyRetryAfter(): void
    {
        $httpClient = $this->createMockHttpClient([
            // First request: 429 with only header
            $this->createJsonResponse(429, [
                'success' => false,
                'message' => 'Rate limit exceeded',
                // No retry_after in body
            ], ['Retry-After' => '1']),
            // Second request: success
            $this->createSuccessResponse(['formats' => []]),
        ], maxRetries: 1);

        $result = $httpClient->get('convert/supported-formats');

        $this->assertArrayHasKey('data', $result);
        $this->assertCount(2, $this->requestHistory);
    }

    /**
     * When retryOnRateLimit is false, no retry should happen.
     */
    public function testNoRetryWhenDisabled(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(429, [
                'success' => false,
                'error_code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Rate limit exceeded',
                'retry_after' => 60,
                'limit' => 100,
                'window' => 'daily',
            ]),
        ], retryOnRateLimit: false);

        $this->expectException(RateLimitException::class);
        $httpClient->get('convert/supported-formats');
    }

    /**
     * After max retries exhausted, RateLimitException should be thrown.
     */
    public function testMaxRetriesExhausted(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(429, [
                'success' => false,
                'message' => 'Rate limit exceeded',
                'retry_after' => 1,
            ]),
            $this->createJsonResponse(429, [
                'success' => false,
                'message' => 'Rate limit exceeded',
                'retry_after' => 1,
            ]),
            $this->createJsonResponse(429, [
                'success' => false,
                'message' => 'Rate limit exceeded',
                'retry_after' => 1,
            ]),
        ], maxRetries: 1);

        // maxRetries=1 means 2 total attempts (1 initial + 1 retry)
        // Third 429 never reached; second one triggers final exception
        $this->expectException(RateLimitException::class);
        $httpClient->get('convert/supported-formats');
    }

    /**
     * Successful response after rate limit retry.
     */
    public function testSuccessAfterRateLimitRetry(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(429, [
                'success' => false,
                'message' => 'Rate limit exceeded',
                'retry_after' => 1,
            ]),
            $this->createSuccessResponse([
                'svg' => '<svg></svg>',
                'file_size' => 100,
                'conversion_time' => 0.1,
            ]),
        ], maxRetries: 3);

        $result = $httpClient->get('convert/image-to-svg');

        $this->assertTrue($result['success']);
        $this->assertCount(2, $this->requestHistory);
    }

    /**
     * Non-JSON 429 response should still trigger retry.
     */
    public function testRetryOnNonJson429(): void
    {
        $httpClient = $this->createMockHttpClient([
            new Response(429, ['Retry-After' => '1'], 'Rate Limited'),
            $this->createSuccessResponse(['formats' => []]),
        ], maxRetries: 1);

        $result = $httpClient->get('convert/supported-formats');

        $this->assertCount(2, $this->requestHistory);
    }
}
