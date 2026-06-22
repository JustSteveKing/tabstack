<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class AgentAutomateInput
{
    /**
     * Submits a response to an interactive form-data request emitted during an
     * automate task. Provide field values, or set $cancelled to decline.
     *
     * Input requests expire after 2 minutes; the endpoint returns 410 Gone once
     * expired or already answered.
     *
     * @param string $requestId Identifier from the interactive:form_data:request event (path parameter).
     * @param list<InputField>|null $fields Field values to submit. Required unless $cancelled is true.
     * @param bool|null $cancelled Set true to decline the request instead of supplying fields.
     */
    public function __construct(
        public string $requestId,
        public ?array $fields = null,
        public ?bool $cancelled = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [];

        if (null !== $this->cancelled) {
            $payload['cancelled'] = $this->cancelled;
        }

        if (null !== $this->fields) {
            $payload['fields'] = array_map(
                static fn(InputField $field): array => $field->toArray(),
                $this->fields,
            );
        }

        return $payload;
    }
}
