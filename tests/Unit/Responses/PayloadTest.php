<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit\Responses;

use BadMethodCallException;
use JustSteveKing\Tabstack\Responses\Payload;
use PHPUnit\Framework\TestCase;

final class PayloadTest extends TestCase
{
    public function test_reads_values_via_get_and_array_access(): void
    {
        $payload = new Payload(['answer' => 'Done', 'count' => 3]);

        self::assertSame('Done', $payload->get('answer'));
        self::assertSame('Done', $payload['answer']);
        self::assertSame(3, $payload['count']);
    }

    public function test_get_returns_default_for_missing_key(): void
    {
        $payload = new Payload(['answer' => 'Done']);

        self::assertNull($payload->get('missing'));
        self::assertSame('fallback', $payload->get('missing', 'fallback'));
    }

    public function test_has_and_offset_exists(): void
    {
        $payload = new Payload(['answer' => 'Done', 'empty' => null]);

        self::assertTrue($payload->has('answer'));
        self::assertTrue($payload->has('empty'));
        self::assertFalse($payload->has('missing'));
        self::assertArrayHasKey('answer', $payload);
        self::assertArrayNotHasKey('missing', $payload);
    }

    public function test_to_array_returns_underlying_data(): void
    {
        $data = ['answer' => 'Done', 'sources' => ['a', 'b']];

        self::assertSame($data, (new Payload($data))->toArray());
    }

    public function test_is_immutable(): void
    {
        $payload = new Payload(['answer' => 'Done']);

        $this->expectException(BadMethodCallException::class);

        $payload['answer'] = 'changed';
    }
}
