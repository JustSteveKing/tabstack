<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack;

/**
 * Controls automatic retry behaviour for {@see Tabstack::send()}.
 *
 * Rate-limit (429) and connection failures are always retried up to
 * $maxRetries; server errors (5xx) are retried only when $retryServerErrors is
 * true (off by default, since requests are POSTs that may have side effects).
 */
final readonly class RetryConfig
{
    public function __construct(
        public int $maxRetries = 2,
        public int $baseDelayMs = 1000,
        public int $maxDelayMs = 30000,
        public bool $retryServerErrors = false,
    ) {}

    public static function disabled(): self
    {
        return new self(maxRetries: 0);
    }
}
