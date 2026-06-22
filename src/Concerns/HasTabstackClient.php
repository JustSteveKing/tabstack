<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Concerns;

use Http\Discovery\Psr17FactoryDiscovery;
use JsonException;
use JustSteveKing\Tabstack\Tabstack;
use JustSteveKing\Tools\Contracts\Http\ResponseContract;
use JustSteveKing\Tools\Http\Enums\Method;
use JustSteveKing\Tools\Http\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;

trait HasTabstackClient
{
    public function __construct(
        protected Tabstack $tabstack,
    ) {}

    public function request(Method $method, string $uri): RequestInterface
    {
        $path = mb_rtrim($this->tabstack->baseUri->getPath(), '/') . '/' . mb_ltrim($uri, '/');

        return Psr17FactoryDiscovery::findRequestFactory()->createRequest(
            method: $method->value,
            uri: $this->tabstack->baseUri->withPath(
                path: $path,
            ),
        )->withHeader('Authorization', 'Bearer ' . $this->tabstack->apiKey())
            ->withHeader('User-Agent', 'tabstack-php/' . Tabstack::VERSION);
    }

    public function payload(string $payload): StreamInterface
    {
        return Psr17FactoryDiscovery::findStreamFactory()->createStream(
            content: $payload,
        );
    }

    /**
     * @throws JsonException
     */
    public function sendJson(RequestInterface $request): ResponseContract
    {
        return Response::fromPsrResponse(
            response: $this->tabstack->send(request: $request),
        );
    }
}
