<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class InputField
{
    /**
     * @param string $ref Field reference supplied by the interactive form-data request event.
     * @param string $value Value to submit for the field.
     */
    public function __construct(
        public string $ref,
        public string $value,
    ) {}

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'ref' => $this->ref,
            'value' => $this->value,
        ];
    }
}
