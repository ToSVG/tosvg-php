<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown when authentication fails (HTTP 401).
 *
 * Error codes: MISSING_API_KEY, INVALID_API_KEY, EXPIRED_API_KEY, INACTIVE_API_KEY
 */
class AuthenticationException extends ToSVGException
{
    public function __construct(
        string $message = 'Authentication failed',
        ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: 401,
            errorCode: $errorCode,
            previous: $previous,
        );
    }
}
