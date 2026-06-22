<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Sse;

use Generator;
use IteratorAggregate;
use Psr\Http\Message\ResponseInterface;
use Traversable;

/**
 * Parses a PSR-7 response body containing a Server-Sent Events stream.
 *
 * The body is read incrementally: each event is yielded as soon as its
 * terminating blank line arrives, so callers process events as they stream in
 * rather than after the connection closes.
 *
 * Per the SSE spec, an `id:` field is "sticky" — it sets the last event id that
 * subsequent events inherit until a new id appears. The most recent id is
 * available via {@see lastEventId()} for reconnection via the `Last-Event-ID`
 * header.
 *
 * Yields raw event arrays of shape: array{event: string|null, data: mixed, id: string|null}
 *
 * @implements IteratorAggregate<int, array{event: string|null, data: mixed, id: string|null}>
 */
final class SseStream implements IteratorAggregate
{
    private const int CHUNK_SIZE = 8192;

    private ?string $lastEventId = null;

    public function __construct(
        private readonly ResponseInterface $response,
    ) {}

    public function lastEventId(): ?string
    {
        return $this->lastEventId;
    }

    /**
     * @return Generator<int, array{event: string|null, data: mixed, id: string|null}, mixed, void>
     */
    public function getIterator(): Traversable
    {
        $body = $this->response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        $buffer = '';

        while ( ! $body->eof()) {
            $chunk = $body->read(self::CHUNK_SIZE);

            if ('' === $chunk) {
                break;
            }

            $buffer .= $chunk;

            while (1 === preg_match('/\r?\n\r?\n/', $buffer, $matches, PREG_OFFSET_CAPTURE)) {
                $boundary = (int) $matches[0][1];
                $length = mb_strlen($matches[0][0], '8bit');

                $block = mb_substr($buffer, 0, $boundary, '8bit');
                $buffer = mb_substr($buffer, $boundary + $length, null, '8bit');

                $event = $this->dispatch($block);

                if (null !== $event) {
                    yield $event;
                }
            }
        }

        $event = $this->dispatch($buffer);

        if (null !== $event) {
            yield $event;
        }
    }

    /**
     * Parse a block and, if it carries data, return the event with the current
     * sticky last event id applied. Updates {@see $lastEventId} when the block
     * defines an `id:` field.
     *
     * @return array{event: string|null, data: mixed, id: string|null}|null
     */
    private function dispatch(string $block): ?array
    {
        $parsed = $this->parse($block);

        if (null !== $parsed['id']) {
            $this->lastEventId = $parsed['id'];
        }

        if ([] === $parsed['data']) {
            return null;
        }

        $raw = implode("\n", $parsed['data']);
        $decoded = json_decode($raw, associative: true);

        return [
            'event' => $parsed['event'],
            'data' => $decoded ?? $raw,
            'id' => $this->lastEventId,
        ];
    }

    /**
     * Split a raw block into its SSE fields.
     *
     * @return array{event: string|null, data: list<string>, id: string|null}
     */
    private function parse(string $block): array
    {
        $eventType = null;
        $id = null;
        $dataLines = [];

        foreach (preg_split('/\r?\n/', $block) ?: [] as $line) {
            if ('' === $line || str_starts_with($line, ':') || ! str_contains($line, ':')) {
                continue;
            }

            [$field, $value] = explode(':', $line, 2);
            $value = mb_ltrim($value, ' ');

            match ($field) {
                'event' => $eventType = $value,
                'data' => $dataLines[] = $value,
                'id' => $id = $value,
                default => null,
            };
        }

        return ['event' => $eventType, 'data' => $dataLines, 'id' => $id];
    }
}
