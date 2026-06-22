<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Sse;

use Generator;
use IteratorAggregate;
use JustSteveKing\Tabstack\Responses\AutomateEvent;
use JustSteveKing\Tabstack\Responses\AutomateResult;
use JustSteveKing\Tabstack\Responses\Payload;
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

    /**
     * Invoke the handler for each event as it streams in.
     *
     * @param callable(AutomateEvent): void $handler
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
     * @return list<AutomateEvent>
     */
    public function collect(): array
    {
        return iterator_to_array($this, false);
    }

    /**
     * Consume the stream until the task settles and return the terminal event
     * ("complete", "done", or "error"), or the last event seen if none match.
     */
    public function wait(): ?AutomateEvent
    {
        $last = null;

        foreach ($this as $event) {
            $last = $event;

            if (in_array($event->event, ['complete', 'done', 'error'], true)) {
                return $event;
            }
        }

        return $last;
    }

    /**
     * Consume the stream and return the typed final result, or null if the
     * stream ended without a `complete` event.
     */
    public function result(): ?AutomateResult
    {
        foreach ($this as $event) {
            if ('complete' === $event->event && $event->data instanceof Payload) {
                return AutomateResult::fromArray($event->data->toArray());
            }
        }

        return null;
    }

    /**
     * The most recent SSE event id seen, for reconnection via Last-Event-ID.
     */
    public function lastEventId(): ?string
    {
        return $this->stream->lastEventId();
    }
}
