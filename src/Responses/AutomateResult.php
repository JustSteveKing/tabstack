<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

/**
 * Typed view of an automate stream's terminal `complete` event.
 */
final readonly class AutomateResult
{
    public function __construct(
        public bool $success,
        public ?string $finalAnswer = null,
        public ?AutomateStats $stats = null,
        public ?AutomateError $error = null,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            success: true === ($data['success'] ?? null),
            finalAnswer: is_string($data['finalAnswer'] ?? null) ? $data['finalAnswer'] : null,
            stats: is_array($data['stats'] ?? null) ? AutomateStats::fromArray($data['stats']) : null,
            error: is_array($data['error'] ?? null) ? AutomateError::fromArray($data['error']) : null,
        );
    }
}
