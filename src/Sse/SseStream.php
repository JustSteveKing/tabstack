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
 * Yields raw event arrays of shape: array{event: string|null, data: mixed}
 *
 * @implements IteratorAggregate<int, array{event: string|null, data: mixed}>
 */
final class SseStream implements IteratorAggregate
{
    public function __construct(
        private readonly ResponseInterface $response,
    ) {}

    /**
     * @return Generator<int, array{event: string|null, data: mixed}, mixed, void>
     */
    public function getIterator(): Traversable
    {
        $contents = $this->response->getBody()->getContents();
        $lines = preg_split('/\r?\n/', $contents) ?: [];

        $eventType = null;
        $dataLines = [];

        foreach ($lines as $line) {
            if ('' === $line) {
                if ([] !== $dataLines) {
                    $raw = implode("\n", $dataLines);
                    $decoded = json_decode($raw, associative: true);
                    yield ['event' => $eventType, 'data' => $decoded ?? $raw];
                }
                $eventType = null;
                $dataLines = [];
                continue;
            }

            if (str_starts_with($line, ':')) {
                continue;
            }

            if (str_contains($line, ':')) {
                [$field, $value] = explode(':', $line, 2);
                $value = mb_ltrim($value, ' ');

                match ($field) {
                    'event' => $eventType = $value,
                    'data' => $dataLines[] = $value,
                    default => null,
                };
            }
        }

        if ([] !== $dataLines) {
            $raw = implode("\n", $dataLines);
            $decoded = json_decode($raw, associative: true);
            yield ['event' => $eventType, 'data' => $decoded ?? $raw];
        }
    }
}
