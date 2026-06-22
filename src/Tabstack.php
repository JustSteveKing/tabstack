<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack;

use Closure;
use Http\Client\Common\PluginClient;
use Http\Discovery\Psr18ClientDiscovery;
use JustSteveKing\Tabstack\Exceptions\ConnectionException;
use JustSteveKing\Tabstack\Exceptions\RateLimitException;
use JustSteveKing\Tabstack\Exceptions\ServerException;
use JustSteveKing\Tabstack\Exceptions\TabstackException;
use JustSteveKing\Tabstack\Resources\Agent;
use JustSteveKing\Tabstack\Resources\Extract;
use JustSteveKing\Tabstack\Resources\Generate;
use Nyholm\Psr7\Uri;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;

final class Tabstack
{
    public const string VERSION = '0.1.0';

    public const string DEFAULT_BASE_URI = 'https://api.tabstack.ai/v1';

    /**
     * @param Closure(int): void|null $sleeper Sleep callback (microseconds); defaults to usleep(). Injectable for tests.
     */
    public function __construct(
        #[SensitiveParameter]
        private readonly string $apiKey,
        private ClientInterface $client,
        public readonly Uri $baseUri,
        private readonly RetryConfig $retry = new RetryConfig(),
        private readonly ?Closure $sleeper = null,
    ) {}

    /**
     * Create a configured client. Pass a custom $baseUri to target a different
     * environment, inject your own PSR-18 $client (e.g. one configured with
     * timeouts), or tune automatic retries with $retry.
     */
    public static function make(
        string $apiKey,
        ?string $baseUri = null,
        ?ClientInterface $client = null,
        ?RetryConfig $retry = null,
    ): self {
        return new Tabstack(
            apiKey: $apiKey,
            client: $client ?? new PluginClient(
                client: Psr18ClientDiscovery::find(),
                plugins: [],
            ),
            baseUri: new Uri(
                uri: $baseUri ?? self::DEFAULT_BASE_URI,
            ),
            retry: $retry ?? new RetryConfig(),
        );
    }

    public function agent(): Agent
    {
        return new Agent(
            tabstack: $this,
        );
    }

    public function extract(): Extract
    {
        return new Extract(
            tabstack: $this,
        );
    }

    public function generate(): Generate
    {
        return new Generate(
            tabstack: $this,
        );
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * Dispatch a PSR-7 request, retrying transient failures per the configured
     * {@see RetryConfig}. Throws a {@see TabstackException} subclass on a
     * non-2xx response or a transport failure once retries are exhausted.
     *
     * @throws TabstackException
     */
    public function send(RequestInterface $request): ResponseInterface
    {
        $attempt = 0;

        while (true) {
            try {
                return $this->dispatch($request);
            } catch (TabstackException $exception) {
                if ( ! $this->shouldRetry($exception, $attempt)) {
                    throw $exception;
                }

                $this->sleepBeforeRetry($exception, $attempt);
                ++$attempt;
            }
        }
    }

    private function dispatch(RequestInterface $request): ResponseInterface
    {
        try {
            $response = $this->client->sendRequest(
                request: $request,
            );
        } catch (ClientExceptionInterface $exception) {
            throw new ConnectionException(
                message: $exception->getMessage(),
                previous: $exception,
            );
        }

        if ($response->getStatusCode() >= 400) {
            throw TabstackException::fromResponse($response);
        }

        return $response;
    }

    private function shouldRetry(TabstackException $exception, int $attempt): bool
    {
        if ($attempt >= $this->retry->maxRetries) {
            return false;
        }

        return match (true) {
            $exception instanceof RateLimitException, $exception instanceof ConnectionException => true,
            $exception instanceof ServerException => $this->retry->retryServerErrors,
            default => false,
        };
    }

    private function sleepBeforeRetry(TabstackException $exception, int $attempt): void
    {
        $delayMs = $exception instanceof RateLimitException && null !== $exception->retryAfter
            ? $exception->retryAfter * 1000
            : min($this->retry->baseDelayMs * (2 ** $attempt), $this->retry->maxDelayMs);

        $sleeper = $this->sleeper ?? static function (int $microseconds): void {
            usleep($microseconds);
        };

        $sleeper($delayMs * 1000);
    }
}
