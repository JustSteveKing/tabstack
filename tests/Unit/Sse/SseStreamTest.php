<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit\Sse;

use JustSteveKing\Tabstack\Sse\SseStream;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class SseStreamTest extends TestCase
{
    public function test_parses_multiple_events(): void
    {
        $body = "event: start\ndata: {\"status\":\"go\"}\n\nevent: complete\ndata: {\"ok\":true}\n\n";

        $events = iterator_to_array(new SseStream(new Response(body: $body)), false);

        self::assertCount(2, $events);
        self::assertSame(['event' => 'start', 'data' => ['status' => 'go'], 'id' => null], $events[0]);
        self::assertSame(['event' => 'complete', 'data' => ['ok' => true], 'id' => null], $events[1]);
    }

    public function test_applies_sticky_event_id_and_tracks_last_event_id(): void
    {
        $body = "id: 1\nevent: a\ndata: {\"n\":1}\n\nevent: b\ndata: {\"n\":2}\n\nid: 3\nevent: c\ndata: {\"n\":3}\n\n";

        $stream = new SseStream(new Response(body: $body));
        $events = iterator_to_array($stream, false);

        self::assertSame('1', $events[0]['id']);
        self::assertSame('1', $events[1]['id']); // sticky — inherits the last id
        self::assertSame('3', $events[2]['id']);
        self::assertSame('3', $stream->lastEventId());
    }

    public function test_handles_crlf_line_endings(): void
    {
        $body = "event: start\r\ndata: {\"n\":1}\r\n\r\n";

        $events = iterator_to_array(new SseStream(new Response(body: $body)), false);

        self::assertSame([['event' => 'start', 'data' => ['n' => 1], 'id' => null]], $events);
    }

    public function test_concatenates_multi_line_data(): void
    {
        $body = "data: line one\ndata: line two\n\n";

        $events = iterator_to_array(new SseStream(new Response(body: $body)), false);

        self::assertSame([['event' => null, 'data' => "line one\nline two", 'id' => null]], $events);
    }

    public function test_ignores_comment_lines(): void
    {
        $body = ": keep-alive\nevent: ping\ndata: {\"v\":1}\n\n";

        $events = iterator_to_array(new SseStream(new Response(body: $body)), false);

        self::assertSame([['event' => 'ping', 'data' => ['v' => 1], 'id' => null]], $events);
    }

    public function test_emits_trailing_event_without_blank_line(): void
    {
        $body = "event: complete\ndata: {\"done\":true}";

        $events = iterator_to_array(new SseStream(new Response(body: $body)), false);

        self::assertSame([['event' => 'complete', 'data' => ['done' => true], 'id' => null]], $events);
    }

    public function test_skips_events_without_data(): void
    {
        $body = "event: noise\n\nevent: real\ndata: {\"v\":2}\n\n";

        $events = iterator_to_array(new SseStream(new Response(body: $body)), false);

        self::assertSame([['event' => 'real', 'data' => ['v' => 2], 'id' => null]], $events);
    }
}
