<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

use Throwable;

/**
 * Thrown for HTTP 429 responses (rate limit exceeded).
 */
final class RateLimitException extends TabstackException
{
    /**
     * @param array<array-key, mixed> $body Decoded error response body.
     * @param int|null $retryAfter Seconds to wait before retrying, from the Retry-After header.
     */
    public function __construct(
        string $message,
        int $statusCode = 429,
        array $body = [],
        public readonly ?int $retryAfter = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $body, $previous);
    }
}
