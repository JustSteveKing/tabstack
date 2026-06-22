<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

final readonly class AutomateError
{
    public function __construct(
        public ?string $code = null,
        public ?string $message = null,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: is_string($data['code'] ?? null) ? $data['code'] : null,
            message: is_string($data['message'] ?? null) ? $data['message'] : null,
        );
    }
}
