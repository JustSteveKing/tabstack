<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

final readonly class ResearchEvent
{
    /**
     * @param ResearchEventType|null $event The event type: phase, progress, complete, or error.
     * @param mixed|null $data Event payload data
     */
    public function __construct(
        public ?ResearchEventType $event = null,
        public mixed $data = null,
    ) {}

    /**
     * @param array<string,mixed> $data
     * @return ResearchEvent
     */
    public static function fromArray(array $data): self
    {
        $eventType = null;

        if (is_string($data['event'] ?? null)) {
            $eventType = ResearchEventType::tryFrom($data['event']);
        }

        return new self(
            event: $eventType,
            data: $data['data'] ?? null,
        );
    }
}
