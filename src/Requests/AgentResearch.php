<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class AgentResearch
{
    /**
     * @param string $query The research query or question to answer.
     * @param int|null $fetchTimeout Timeout in seconds for fetching web pages.
     * @param ResearchMode|null $mode Research mode: fast (quick answers), balanced (standard research, default).
     * @param bool|null $nocache Skip cache and force fresh research.
     */
    public function __construct(
        public string $query,
        public ?int $fetchTimeout = null,
        public ?ResearchMode $mode = null,
        public ?bool $nocache = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = ['query' => $this->query];

        if (null !== $this->fetchTimeout) {
            $payload['fetch_timeout'] = $this->fetchTimeout;
        }

        if ($this->mode instanceof ResearchMode) {
            $payload['mode'] = $this->mode->value;
        }

        if (null !== $this->nocache) {
            $payload['nocache'] = $this->nocache;
        }

        return $payload;
    }
}
