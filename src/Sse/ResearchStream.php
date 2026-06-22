<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Sse;

use Generator;
use IteratorAggregate;
use JustSteveKing\Tabstack\Responses\Payload;
use JustSteveKing\Tabstack\Responses\ResearchEvent;
use JustSteveKing\Tabstack\Responses\ResearchResult;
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

    /**
     * Invoke the handler for each event as it streams in.
     *
     * @param callable(ResearchEvent): void $handler
     */
    public function each(callable $handler): void
    {
        foreach ($this as $event) {
            $handler($event);
        }
    }

    /**
     * Drain the entire stream into an array of events.
     *
     * @return list<ResearchEvent>
     */
    public function collect(): array
    {
        return iterator_to_array($this, false);
    }

    /**
     * Consume the stream until the research settles and return the terminal
     * event ("complete" or "error"), or the last event seen if none match.
     */
    public function wait(): ?ResearchEvent
    {
        $last = null;

        foreach ($this as $event) {
            $last = $event;

            if (in_array($event->event, ['complete', 'error'], true)) {
                return $event;
            }
        }

        return $last;
    }

    /**
     * Consume the stream and return the typed final report, or null if the
     * stream ended without a successful `complete` event.
     */
    public function result(): ?ResearchResult
    {
        $event = $this->wait();

        if (null === $event || 'complete' !== $event->event || ! $event->data instanceof Payload) {
            return null;
        }

        return ResearchResult::fromArray($event->data->toArray());
    }

    /**
     * The most recent SSE event id seen, for reconnection via Last-Event-ID.
     */
    public function lastEventId(): ?string
    {
        return $this->stream->lastEventId();
    }
}
