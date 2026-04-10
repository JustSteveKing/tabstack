<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack;

use Http\Client\Common\PluginClient;
use Http\Discovery\Psr18ClientDiscovery;
use JustSteveKing\Tabstack\Resources\Agent;
use JustSteveKing\Tabstack\Resources\Extract;
use JustSteveKing\Tabstack\Resources\Generate;
use Nyholm\Psr7\Uri;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;

final class Tabstack
{
    public function __construct(
        #[SensitiveParameter]
        private readonly string $apiKey,
        private ClientInterface $client,
        public readonly Uri $baseUri,
    ) {}

    public static function make(string $apiKey): self
    {
        return new Tabstack(
            apiKey: $apiKey,
            client: new PluginClient(
                client: Psr18ClientDiscovery::find(),
                plugins: [],
            ),
            baseUri: new Uri(
                uri: 'https://api.tabstack.com/v1',
            ),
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

    public function send(RequestInterface $request): ResponseInterface
    {
        return $this->client->sendRequest(
            request: $request,
        );
    }
}
