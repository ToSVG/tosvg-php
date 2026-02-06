<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use GuzzleHttp\Psr7\Response;
use ToSVG\Exceptions\AuthenticationException;
use ToSVG\Exceptions\BadRequestException;
use ToSVG\Exceptions\ForbiddenException;
use ToSVG\Exceptions\NetworkException;
use ToSVG\Exceptions\RateLimitException;
use ToSVG\Exceptions\ServerException;
use ToSVG\Exceptions\ToSVGException;
use ToSVG\Exceptions\ValidationException;

class ErrorHandlingTest extends TestCase
{
    public function testAuthenticationErrorMissingKey(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(401, [
                'success' => false,
                'error_code' => 'MISSING_API_KEY',
                'message' => 'API key is required',
            ]),
        ]);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('API key is required');

        $httpClient->get('convert/supported-formats');
    }

    public function testAuthenticationErrorInvalidKey(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(401, [
                'success' => false,
                'error_code' => 'INVALID_API_KEY',
                'message' => 'The provided API key is invalid',
            ]),
        ]);

        try {
            $httpClient->get('convert/supported-formats');
            $this->fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            $this->assertSame(401, $e->statusCode);
            $this->assertSame('INVALID_API_KEY', $e->errorCode);
        }
    }

    public function testAuthenticationErrorExpiredKey(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(401, [
                'success' => false,
                'error_code' => 'EXPIRED_API_KEY',
                'message' => 'The API key has expired',
            ]),
        ]);

        try {
            $httpClient->get('convert/supported-formats');
            $this->fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            $this->assertSame('EXPIRED_API_KEY', $e->errorCode);
        }
    }

    public function testForbiddenIpRestricted(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(403, [
                'success' => false,
                'error_code' => 'IP_RESTRICTED',
                'message' => 'Your IP address is not allowed',
            ]),
        ]);

        try {
            $httpClient->get('convert/supported-formats');
            $this->fail('Expected ForbiddenException');
        } catch (ForbiddenException $e) {
            $this->assertSame(403, $e->statusCode);
            $this->assertSame('IP_RESTRICTED', $e->errorCode);
        }
    }

    public function testForbiddenSubscriptionRequired(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(403, [
                'success' => false,
                'error_code' => 'SUBSCRIPTION_REQUIRED',
                'message' => 'An active subscription is required',
            ]),
        ]);

        $this->expectException(ForbiddenException::class);
        $httpClient->get('convert/supported-formats');
    }

    public function testValidationError(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(422, [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => [
                    'image' => ['The image field is required.'],
                    'width' => ['The width must be between 1 and 4096.'],
                ],
            ]),
        ]);

        try {
            $httpClient->get('resize/image');
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertCount(2, $e->errors);
            $this->assertTrue($e->hasFieldErrors('image'));
            $this->assertSame(['The image field is required.'], $e->getFieldErrors('image'));
            $this->assertFalse($e->hasFieldErrors('nonexistent'));
            $this->assertEmpty($e->getFieldErrors('nonexistent'));
        }
    }

    public function testBadRequestUnsupportedFormat(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(400, [
                'success' => false,
                'error_code' => 'UNSUPPORTED_FORMAT',
                'message' => 'File format not supported',
            ]),
        ]);

        try {
            $httpClient->get('convert/image-to-svg');
            $this->fail('Expected BadRequestException');
        } catch (BadRequestException $e) {
            $this->assertSame(400, $e->statusCode);
            $this->assertSame('UNSUPPORTED_FORMAT', $e->errorCode);
        }
    }

    public function testBadRequestFileTooLarge(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(400, [
                'success' => false,
                'error_code' => 'FILE_TOO_LARGE',
                'message' => 'File exceeds maximum size',
            ]),
        ]);

        $this->expectException(BadRequestException::class);
        $httpClient->get('convert/image-to-svg');
    }

    public function testRateLimitExceeded(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(429, [
                'success' => false,
                'error_code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Daily rate limit exceeded',
                'retry_after' => 3600,
                'limit' => 100,
                'window' => 'daily',
            ], ['Retry-After' => '3600']),
        ], retryOnRateLimit: false);

        try {
            $httpClient->get('convert/image-to-svg');
            $this->fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            $this->assertSame(429, $e->statusCode);
            $this->assertSame(3600, $e->retryAfter);
            $this->assertSame(100, $e->limit);
            $this->assertSame('daily', $e->window);
        }
    }

    public function testServerError500(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(500, [
                'success' => false,
                'error_code' => 'INTERNAL_ERROR',
                'message' => 'An unexpected error occurred',
            ]),
        ]);

        try {
            $httpClient->get('convert/image-to-svg');
            $this->fail('Expected ServerException');
        } catch (ServerException $e) {
            $this->assertSame(500, $e->statusCode);
            $this->assertSame('INTERNAL_ERROR', $e->errorCode);
        }
    }

    /**
     * 502/503/504 responses may have non-JSON bodies.
     * SDK must handle json_decode failure and throw ServerException with raw status.
     */
    public function testNonJsonGatewayError502(): void
    {
        $httpClient = $this->createMockHttpClient([
            new Response(502, [], '<html><body>Bad Gateway</body></html>'),
        ]);

        try {
            $httpClient->get('convert/image-to-svg');
            $this->fail('Expected ServerException');
        } catch (ServerException $e) {
            $this->assertSame(502, $e->statusCode);
            $this->assertStringContainsString('Server Error', $e->getMessage());
            $this->assertNull($e->errorCode);
        }
    }

    public function testNonJsonGatewayError503(): void
    {
        $httpClient = $this->createMockHttpClient([
            new Response(503, [], 'Service Unavailable'),
        ]);

        try {
            $httpClient->get('convert/image-to-svg');
            $this->fail('Expected ServerException');
        } catch (ServerException $e) {
            $this->assertSame(503, $e->statusCode);
        }
    }

    public function testNonJsonGatewayError504(): void
    {
        $httpClient = $this->createMockHttpClient([
            new Response(504, [], ''),
        ]);

        $this->expectException(ServerException::class);
        $httpClient->get('convert/image-to-svg');
    }

    /**
     * error_code field may not always be present — null-safe check.
     */
    public function testErrorResponseWithoutErrorCode(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(400, [
                'success' => false,
                'message' => 'Something went wrong',
                // No error_code field
            ]),
        ]);

        try {
            $httpClient->get('convert/image-to-svg');
            $this->fail('Expected BadRequestException');
        } catch (BadRequestException $e) {
            $this->assertNull($e->errorCode);
            $this->assertSame('Something went wrong', $e->getMessage());
        }
    }

    public function testEmptyApiKeyThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API key cannot be empty');

        new \ToSVG\ToSVGClient('');
    }

    public function testRateLimitHeadersParsed(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse(
                ['formats' => []],
                [
                    'X-RateLimit-Limit' => '1000',
                    'X-RateLimit-Remaining' => '995',
                    'X-RateLimit-Reset' => '1738886400',
                ],
            ),
        ]);

        $httpClient->get('convert/supported-formats');

        $rateLimitInfo = $httpClient->getRateLimitInfo();
        $this->assertNotNull($rateLimitInfo);
        $this->assertSame(1000, $rateLimitInfo->limit);
        $this->assertSame(995, $rateLimitInfo->remaining);
        $this->assertSame(1738886400, $rateLimitInfo->resetAt);
        $this->assertFalse($rateLimitInfo->isExhausted());
    }
}
