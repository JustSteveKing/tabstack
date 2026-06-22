<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

final readonly class AutomateStats
{
    public function __construct(
        public ?int $iterations = null,
        public ?int $durationMs = null,
        public ?int $actionCount = null,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            iterations: is_numeric($data['iterations'] ?? null) ? (int) $data['iterations'] : null,
            durationMs: is_numeric($data['durationMs'] ?? null) ? (int) $data['durationMs'] : null,
            actionCount: is_numeric($data['actionCount'] ?? null) ? (int) $data['actionCount'] : null,
        );
    }
}
