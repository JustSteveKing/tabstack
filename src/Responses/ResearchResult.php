<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

/**
 * Typed view of a research stream's terminal `complete` event.
 *
 * The headline fields are typed; the rich, open-ended metadata (cited pages,
 * metrics, judgments, outline, ...) is exposed as a {@see Payload}.
 */
final readonly class ResearchResult
{
    public function __construct(
        public string $report,
        public string $message,
        public ?int $timestamp,
        public Payload $metadata,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            report: is_string($data['report'] ?? null) ? $data['report'] : '',
            message: is_string($data['message'] ?? null) ? $data['message'] : '',
            timestamp: is_numeric($data['timestamp'] ?? null) ? (int) $data['timestamp'] : null,
            metadata: new Payload(is_array($data['metadata'] ?? null) ? $data['metadata'] : []),
        );
    }
}
