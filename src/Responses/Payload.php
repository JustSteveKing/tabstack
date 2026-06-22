<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

use ArrayAccess;
use BadMethodCallException;

/**
 * Lightweight, immutable wrapper around a decoded SSE event payload.
 *
 * Gives object/array access to event data without a typed DTO per event type.
 *
 * @implements ArrayAccess<array-key, mixed>
 */
final readonly class Payload implements ArrayAccess
{
    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(
        private array $data,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->data);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new BadMethodCallException('Payload is immutable.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new BadMethodCallException('Payload is immutable.');
    }
}
