<?php

declare(strict_types=1);

namespace ToSVG\Data;

/**
 * Rate limit information parsed from API response headers.
 */
readonly class RateLimitInfo
{
    public function __construct(
        public int $limit,
        public int $remaining,
        public int $resetAt,
    ) {
    }

    /**
     * Create from response headers.
     *
     * @param array<string, string[]> $headers Response headers
     */
    public static function fromHeaders(array $headers): ?self
    {
        $limit = $headers['X-RateLimit-Limit'][0] ?? $headers['x-ratelimit-limit'][0] ?? null;
        $remaining = $headers['X-RateLimit-Remaining'][0] ?? $headers['x-ratelimit-remaining'][0] ?? null;
        $resetAt = $headers['X-RateLimit-Reset'][0] ?? $headers['x-ratelimit-reset'][0] ?? null;

        if ($limit === null || $remaining === null || $resetAt === null) {
            return null;
        }

        return new self(
            limit: (int) $limit,
            remaining: (int) $remaining,
            resetAt: (int) $resetAt,
        );
    }

    /**
     * Check if the rate limit has been reached.
     */
    public function isExhausted(): bool
    {
        return $this->remaining <= 0;
    }

    /**
     * Get the DateTime when the rate limit resets.
     */
    public function getResetDate(): \DateTimeImmutable
    {
        return (new \DateTimeImmutable())->setTimestamp($this->resetAt);
    }

    /**
     * Get seconds until rate limit resets.
     */
    public function getSecondsUntilReset(): int
    {
        return max(0, $this->resetAt - time());
    }
}
