<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Requests\ExtractJson;
use JustSteveKing\Tabstack\Tabstack;
use JustSteveKing\Tabstack\Tests\Support\TabstackTestCase;
use Nyholm\Psr7\Response;

final class ClientConfigurationTest extends TabstackTestCase
{
    public function test_make_defaults_to_production_base_uri(): void
    {
        $client = Tabstack::make(apiKey: 'key', client: new Client());

        self::assertSame('https://api.tabstack.ai/v1', (string) $client->baseUri);
    }

    public function test_make_accepts_a_custom_base_uri(): void
    {
        $client = Tabstack::make(apiKey: 'key', baseUri: 'https://staging.tabstack.test/v1', client: new Client());

        self::assertSame('https://staging.tabstack.test/v1', (string) $client->baseUri);
    }

    public function test_make_uses_the_injected_client(): void
    {
        $mock = new Client();
        $mock->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: '{"ok":true}'));

        Tabstack::make(apiKey: 'key', baseUri: 'https://staging.tabstack.test/v1', client: $mock)
            ->extract()
            ->json(new ExtractJson(jsonSchema: ['type' => 'object'], url: 'https://example.com'));

        $request = $mock->getLastRequest();

        self::assertNotFalse($request);
        self::assertSame('https://staging.tabstack.test/v1/extract/json', (string) $request->getUri());
    }

    public function test_requests_carry_a_user_agent_header(): void
    {
        $mock = new Client();
        $mock->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: '{}'));

        $this->makeTabstack($mock)->extract()->json(new ExtractJson(jsonSchema: ['type' => 'object'], url: 'https://example.com'));

        $request = $mock->getLastRequest();

        self::assertNotFalse($request);
        self::assertSame('tabstack-php/' . Tabstack::VERSION, $request->getHeaderLine('User-Agent'));
    }
}
