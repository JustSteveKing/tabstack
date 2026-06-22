<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

final readonly class ResearchEvent
{
    /**
     * @param string|null $event The event type (e.g., start, searching:start, writing:end, complete, error).
     * @param mixed $data Event payload: a Payload for object data, otherwise the raw scalar/null.
     * @param string|null $id The SSE event id, if the stream provided one.
     */
    public function __construct(
        public ?string $event = null,
        public mixed $data = null,
        public ?string $id = null,
    ) {}

    /**
     * @param array<string,mixed> $data
     * @return ResearchEvent
     */
    public static function fromArray(array $data): self
    {
        $payload = $data['data'] ?? null;

        return new self(
            event: is_string($data['event'] ?? null) ? $data['event'] : null,
            data: is_array($payload) ? new Payload($payload) : $payload,
            id: is_string($data['id'] ?? null) ? $data['id'] : null,
        );
    }
}
