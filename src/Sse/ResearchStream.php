<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Sse;

use Generator;
use IteratorAggregate;
use JustSteveKing\Tabstack\Responses\ResearchEvent;
use Psr\Http\Message\ResponseInterface;
use Traversable;

/**
 * Typed SSE stream for agent research responses.
 *
 * @implements IteratorAggregate<int, ResearchEvent>
 */
final class ResearchStream implements IteratorAggregate
{
    private readonly SseStream $stream;

    public function __construct(ResponseInterface $response)
    {
        $this->stream = new SseStream($response);
    }

    /**
     * @return Generator<int, ResearchEvent, mixed, void>
     */
    public function getIterator(): Traversable
    {
        foreach ($this->stream as $raw) {
            yield ResearchEvent::fromArray($raw);
        }
    }
}
