<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

final readonly class AutomateEvent
{
    /**
     * @param string|null $event Event payload data
     * @param mixed|null $data The event type (e.g., start, agent:processing, complete)
     */
    public function __construct(
        public ?string $event = null,
        public mixed $data = null,
    ) {}

    /**
     * @param array<string,mixed> $data
     * @return AutomateEvent
     */
    public static function fromArray(array $data): self
    {
        return new self(
            event: is_string($data['event'] ?? null) ? $data['event'] : null,
            data: $data['data'] ?? null,
        );
    }
}
