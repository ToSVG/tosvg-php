<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown on network-level errors (connection failures, timeouts, DNS errors).
 */
class NetworkException extends ToSVGException
{
    public function __construct(
        string $message = 'Network error',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: 0,
            errorCode: null,
            previous: $previous,
        );
    }
}
