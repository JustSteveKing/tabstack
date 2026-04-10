<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

use JustSteveKing\Tools\Contracts\Http\ResponseContract;

final readonly class GenerateJsonResponse
{
    /**
     * @param array<mixed, mixed> $data
     */
    public function __construct(
        public array $data,
    ) {}

    public static function fromResponse(ResponseContract $response): self
    {
        return new self(
            data: $response->json(),
        );
    }
}
