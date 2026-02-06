<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown when access is forbidden (HTTP 403).
 *
 * Error codes: IP_RESTRICTED, SUBSCRIPTION_REQUIRED
 */
class ForbiddenException extends ToSVGException
{
    public function __construct(
        string $message = 'Access forbidden',
        ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: 403,
            errorCode: $errorCode,
            previous: $previous,
        );
    }
}
