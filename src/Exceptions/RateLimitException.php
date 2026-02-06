<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown when rate limit is exceeded (HTTP 429).
 */
class RateLimitException extends ToSVGException
{
    public function __construct(
        string $message = 'Rate limit exceeded',
        public readonly ?int $retryAfter = null,
        public readonly ?int $limit = null,
        public readonly ?string $window = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: 429,
            errorCode: 'RATE_LIMIT_EXCEEDED',
            previous: $previous,
        );
    }
}
