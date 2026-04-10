<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Sse;

use Generator;
use IteratorAggregate;
use JustSteveKing\Tabstack\Responses\AutomateEvent;
use Psr\Http\Message\ResponseInterface;
use Traversable;

/**
 * Typed SSE stream for agent automate responses.
 *
 * @implements IteratorAggregate<int, AutomateEvent>
 */
final class AutomateStream implements IteratorAggregate
{
    private readonly SseStream $stream;

    public function __construct(ResponseInterface $response)
    {
        $this->stream = new SseStream($response);
    }

    /**
     * @return Generator<int, AutomateEvent, mixed, void>
     */
    public function getIterator(): Traversable
    {
        foreach ($this->stream as $raw) {
            yield AutomateEvent::fromArray($raw);
        }
    }
}
