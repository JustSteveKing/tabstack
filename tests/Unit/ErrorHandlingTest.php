<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Exceptions\AuthenticationException;
use JustSteveKing\Tabstack\Exceptions\BadRequestException;
use JustSteveKing\Tabstack\Exceptions\ClientException;
use JustSteveKing\Tabstack\Exceptions\ConnectionException;
use JustSteveKing\Tabstack\Exceptions\NotFoundException;
use JustSteveKing\Tabstack\Exceptions\RateLimitException;
use JustSteveKing\Tabstack\Exceptions\ServerException;
use JustSteveKing\Tabstack\Exceptions\TabstackException;
use JustSteveKing\Tabstack\Exceptions\ValidationException;
use JustSteveKing\Tabstack\Requests\AgentResearch;
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;
use JustSteveKing\Tabstack\Tests\Support\TabstackTestCase;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

final class ErrorHandlingTest extends TabstackTestCase
{
    public function test_throws_authentication_exception_on_401(): void
    {
        $exception = $this->captureMarkdownError(401, '{"error":"invalid api key"}');

        self::assertInstanceOf(AuthenticationException::class, $exception);
        self::assertSame('invalid api key', $exception->getMessage());
        self::assertSame(401, $exception->statusCode);
        self::assertSame(['error' => 'invalid api key'], $exception->body);
    }

    public function test_throws_bad_request_exception_on_400(): void
    {
        self::assertInstanceOf(BadRequestException::class, $this->captureMarkdownError(400, '{"error":"url is required"}'));
    }

    public function test_throws_not_found_exception_on_404(): void
    {
        self::assertInstanceOf(NotFoundException::class, $this->captureMarkdownError(404, '{"error":"not found"}'));
    }

    public function test_throws_validation_exception_on_422(): void
    {
        self::assertInstanceOf(ValidationException::class, $this->captureMarkdownError(422, '{"error":"unprocessable"}'));
    }

    public function test_throws_generic_client_exception_on_409(): void
    {
        self::assertInstanceOf(ClientException::class, $this->captureMarkdownError(409, '{"error":"conflict"}'));
    }

    public function test_throws_server_exception_on_500(): void
    {
        self::assertInstanceOf(ServerException::class, $this->captureMarkdownError(500, '{"error":"boom"}'));
    }

    public function test_throws_rate_limit_exception_with_retry_after(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 429, headers: ['Retry-After' => '30'], body: '{"error":"slow down"}'));

        try {
            $this->makeTabstack($client)->extract()->markdown(new ExtractMarkdown(url: 'https://example.com'));
            self::fail('Expected RateLimitException.');
        } catch (RateLimitException $exception) {
            self::assertSame(30, $exception->retryAfter);
            self::assertSame('slow down', $exception->getMessage());
        }
    }

    public function test_falls_back_to_reason_phrase_when_body_has_no_error(): void
    {
        $exception = $this->captureMarkdownError(500, 'not json at all');

        self::assertSame('Internal Server Error', $exception->getMessage());
        self::assertSame([], $exception->body);
    }

    public function test_streaming_endpoint_throws_on_error_status(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 401, body: '{"error":"invalid api key"}'));

        $this->expectException(AuthenticationException::class);

        $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'));
    }

    public function test_wraps_transport_failure_in_connection_exception(): void
    {
        $client = new Client();
        $client->addException(new class ('network down') extends RuntimeException implements ClientExceptionInterface {});

        try {
            $this->makeTabstack($client)->extract()->markdown(new ExtractMarkdown(url: 'https://example.com'));
            self::fail('Expected ConnectionException.');
        } catch (ConnectionException $exception) {
            self::assertSame('network down', $exception->getMessage());
            self::assertInstanceOf(ClientExceptionInterface::class, $exception->getPrevious());
        }
    }

    private function captureMarkdownError(int $status, string $body): TabstackException
    {
        $client = new Client();
        $client->addResponse(new Response(status: $status, body: $body));

        try {
            $this->makeTabstack($client)->extract()->markdown(new ExtractMarkdown(url: 'https://example.com'));
        } catch (TabstackException $exception) {
            return $exception;
        }

        self::fail(sprintf('Expected a TabstackException for status %d.', $status));
    }
}
