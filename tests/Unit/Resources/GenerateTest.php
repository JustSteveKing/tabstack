<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit\Resources;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Requests\EffortLevel;
use JustSteveKing\Tabstack\Requests\GenerateJson;
use JustSteveKing\Tabstack\Requests\GeoTarget;
use JustSteveKing\Tabstack\Responses\GenerateJsonResponse;
use JustSteveKing\Tabstack\Tests\Support\TabstackTestCase;
use Nyholm\Psr7\Response;

final class GenerateTest extends TabstackTestCase
{
    public function test_json_sends_expected_request_and_maps_response(): void
    {
        $payload = $this->fixtureJson('requests/generate_json.json');
        $responseBody = $this->fixture('responses/generate_json.json');

        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'application/json'], body: $responseBody));

        $response = $this->makeTabstack($client)->generate()->json(new GenerateJson(
            instructions: $payload['instructions'],
            jsonSchema: $payload['json_schema'],
            url: $payload['url'],
            effort: EffortLevel::Max,
            geoTarget: new GeoTarget(country: $payload['geo_target']['country']),
            nocache: $payload['nocache'],
        ));

        self::assertInstanceOf(GenerateJsonResponse::class, $response);
        self::assertSame($this->fixtureJson('responses/generate_json.json'), $response->data);

        $request = $client->getLastRequest();

        self::assertSame('https://api.tabstack.com/v1/generate/json', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }
}
