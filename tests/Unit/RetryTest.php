<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Exceptions\RateLimitException;
use JustSteveKing\Tabstack\Exceptions\ServerException;
use JustSteveKing\Tabstack\Requests\ExtractJson;
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;
use JustSteveKing\Tabstack\RetryConfig;
use JustSteveKing\Tabstack\Tests\Support\TabstackTestCase;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

final class RetryTest extends TabstackTestCase
{
    public function test_retries_rate_limit_then_succeeds_honoring_retry_after(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 429, headers: ['Retry-After' => '2'], body: '{"error":"slow down"}'));
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: '{"ok":true}'));

        $delays = [];
        $tabstack = $this->makeTabstack($client, new RetryConfig(maxRetries: 2), function (int $microseconds) use (&$delays): void {
            $delays[] = $microseconds;
        });

        $tabstack->extract()->json(new ExtractJson(jsonSchema: ['type' => 'object'], url: 'https://example.com'));

        self::assertCount(2, $client->getRequests());
        self::assertSame([2_000_000], $delays); // Retry-After: 2s -> 2,000,000 microseconds
    }

    public function test_gives_up_after_max_retries(): void
    {
        $client = new Client();

        foreach (range(1, 3) as $ignored) {
            $client->addResponse(new Response(status: 429, body: '{"error":"slow down"}'));
        }

        $tabstack = $this->makeTabstack($client, new RetryConfig(maxRetries: 2), fn(int $microseconds): null => null);

        try {
            $tabstack->extract()->markdown(new ExtractMarkdown(url: 'https://example.com'));
            self::fail('Expected RateLimitException after retries exhausted.');
        } catch (RateLimitException) {
            self::assertCount(3, $client->getRequests()); // initial + 2 retries
        }
    }

    public function test_uses_exponential_backoff_when_no_retry_after(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 503, body: '{"error":"unavailable"}'));
        $client->addResponse(new Response(status: 503, body: '{"error":"unavailable"}'));
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: '{"ok":true}'));

        $delays = [];
        $tabstack = $this->makeTabstack(
            $client,
            new RetryConfig(maxRetries: 3, baseDelayMs: 100, retryServerErrors: true),
            function (int $microseconds) use (&$delays): void {
                $delays[] = $microseconds;
            },
        );

        $tabstack->extract()->json(new ExtractJson(jsonSchema: ['type' => 'object'], url: 'https://example.com'));

        // 100ms * 2^0, then 100ms * 2^1 -> microseconds
        self::assertSame([100_000, 200_000], $delays);
    }

    public function test_does_not_retry_server_errors_by_default(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 500, body: '{"error":"boom"}'));

        $tabstack = $this->makeTabstack($client, new RetryConfig(maxRetries: 2), fn(int $microseconds): null => null);

        try {
            $tabstack->extract()->markdown(new ExtractMarkdown(url: 'https://example.com'));
            self::fail('Expected ServerException without retry.');
        } catch (ServerException) {
            self::assertCount(1, $client->getRequests());
        }
    }

    public function test_does_not_retry_client_errors(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 400, body: '{"error":"url is required"}'));

        $tabstack = $this->makeTabstack($client, new RetryConfig(maxRetries: 2), fn(int $microseconds): null => null);

        try {
            $tabstack->extract()->markdown(new ExtractMarkdown(url: 'https://example.com'));
        } catch (\JustSteveKing\Tabstack\Exceptions\BadRequestException) {
            // expected
        }

        self::assertCount(1, $client->getRequests());
    }

    public function test_retries_connection_failures(): void
    {
        $client = new Client();
        $client->addException(new class ('dropped') extends RuntimeException implements ClientExceptionInterface {});
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: '{"ok":true}'));

        $tabstack = $this->makeTabstack($client, new RetryConfig(maxRetries: 2), fn(int $microseconds): null => null);

        $tabstack->extract()->json(new ExtractJson(jsonSchema: ['type' => 'object'], url: 'https://example.com'));

        self::assertCount(2, $client->getRequests());
    }
}
