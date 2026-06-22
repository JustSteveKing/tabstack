<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

use JustSteveKing\Tools\Contracts\Http\ResponseContract;

final readonly class AgentAutomateInputResponse
{
    /**
     * @param string $status Acknowledgement status (e.g., "accepted").
     */
    public function __construct(
        public string $status,
    ) {}

    public static function fromResponse(ResponseContract $response): self
    {
        $data = $response->json();

        return new self(
            status: is_string($data['status'] ?? null) ? $data['status'] : '',
        );
    }
}
