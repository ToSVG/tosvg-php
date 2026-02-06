<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

use Exception;

class ToSVGException extends Exception
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * Create an appropriate exception from an HTTP error response.
     *
     * @param int $statusCode HTTP status code
     * @param array<string, mixed>|null $body Decoded JSON body (null if parsing failed)
     * @param string $rawBody Raw response body for non-JSON errors
     */
    public static function fromResponse(int $statusCode, ?array $body, string $rawBody = ''): static
    {
        $message = $body['message'] ?? "HTTP Error {$statusCode}";
        $errorCode = $body['error_code'] ?? null;

        return match (true) {
            $statusCode === 401 => new AuthenticationException(
                message: $message,
                errorCode: $errorCode,
            ),
            $statusCode === 403 => new ForbiddenException(
                message: $message,
                errorCode: $errorCode,
            ),
            $statusCode === 422 => new ValidationException(
                message: $message,
                errors: $body['errors'] ?? [],
            ),
            $statusCode === 429 => new RateLimitException(
                message: $message,
                retryAfter: $body['retry_after'] ?? null,
                limit: $body['limit'] ?? null,
                window: $body['window'] ?? null,
            ),
            $statusCode === 400 => new BadRequestException(
                message: $message,
                errorCode: $errorCode,
            ),
            $statusCode >= 500 => new ServerException(
                message: $body !== null ? $message : "Server Error (HTTP {$statusCode})",
                statusCode: $statusCode,
                errorCode: $errorCode,
            ),
            default => new self(
                message: $message,
                statusCode: $statusCode,
                errorCode: $errorCode,
            ),
        };
    }
}
