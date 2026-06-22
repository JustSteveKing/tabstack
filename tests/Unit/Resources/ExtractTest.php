<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit\Resources;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Requests\EffortLevel;
use JustSteveKing\Tabstack\Requests\ExtractJson;
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;
use JustSteveKing\Tabstack\Requests\GeoTarget;
use JustSteveKing\Tabstack\Requests\MarkdownContent;
use JustSteveKing\Tabstack\Responses\ExtractJsonResponse;
use JustSteveKing\Tabstack\Responses\ExtractMarkdownResponse;
use JustSteveKing\Tabstack\Tests\Support\TabstackTestCase;
use Nyholm\Psr7\Response;

final class ExtractTest extends TabstackTestCase
{
    public function test_json_sends_expected_request_and_maps_response(): void
    {
        $payload = $this->fixtureJson('requests/extract_json.json');
        $responseBody = $this->fixture('responses/extract_json.json');

        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: $responseBody));

        $response = $this->makeTabstack($client)->extract()->json(new ExtractJson(
            jsonSchema: $payload['json_schema'],
            url: $payload['url'],
            effort: EffortLevel::Standard,
            geoTarget: new GeoTarget(country: $payload['geo_target']['country']),
            nocache: $payload['nocache'],
        ));

        self::assertInstanceOf(ExtractJsonResponse::class, $response);
        self::assertSame($this->fixtureJson('responses/extract_json.json'), $response->data);

        $request = $client->getLastRequest();

        self::assertSame('https://api.tabstack.ai/v1/extract/json', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }

    public function test_markdown_sends_expected_request_and_maps_response(): void
    {
        $payload = $this->fixtureJson('requests/extract_markdown.json');
        $responseBody = $this->fixture('responses/extract_markdown.json');

        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: $responseBody));

        $response = $this->makeTabstack($client)->extract()->markdown(new ExtractMarkdown(
            url: $payload['url'],
            content: MarkdownContent::from($payload['content']),
            effort: EffortLevel::Standard,
            geoTarget: new GeoTarget(country: $payload['geo_target']['country']),
            metadata: $payload['metadata'],
            nocache: $payload['nocache'],
        ));

        self::assertInstanceOf(ExtractMarkdownResponse::class, $response);
        self::assertSame('https://example.com/blog/article', $response->url);
        self::assertSame("# Example Article\n\nThis is a markdown body.", $response->content);
        self::assertNotNull($response->metadata);
        self::assertSame('Example Article', $response->metadata->title);

        $request = $client->getLastRequest();

        self::assertSame('https://api.tabstack.ai/v1/extract/markdown', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }
}
