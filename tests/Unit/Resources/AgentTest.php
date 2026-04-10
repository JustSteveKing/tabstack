<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit\Resources;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Requests\AgentAutomate;
use JustSteveKing\Tabstack\Requests\AgentResearch;
use JustSteveKing\Tabstack\Requests\GeoTarget;
use JustSteveKing\Tabstack\Requests\ResearchMode;
use JustSteveKing\Tabstack\Responses\AutomateEvent;
use JustSteveKing\Tabstack\Responses\ResearchEvent;
use JustSteveKing\Tabstack\Responses\ResearchEventType;
use JustSteveKing\Tabstack\Sse\AutomateStream;
use JustSteveKing\Tabstack\Sse\ResearchStream;
use JustSteveKing\Tabstack\Tests\Support\TabstackTestCase;
use Nyholm\Psr7\Response;

final class AgentTest extends TabstackTestCase
{
    public function test_automate_sends_expected_sse_request(): void
    {
        $payload = $this->fixtureJson('requests/agent_automate.json');
        $sseBody = $this->fixture('responses/agent_automate.sse');

        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $sseBody));

        $stream = $this->makeTabstack($client)->agent()->automate(new AgentAutomate(
            task: $payload['task'],
            data: $payload['data'],
            geoTarget: new GeoTarget(country: $payload['geo_target']['country']),
            guardrails: $payload['guardrails'],
            interactive: $payload['interactive'],
            maxIterations: $payload['maxIterations'],
            maxValidationAttempts: $payload['maxValidationAttempts'],
            url: $payload['url'],
        ));

        self::assertInstanceOf(AutomateStream::class, $stream);

        $events = iterator_to_array($stream);

        self::assertCount(2, $events);

        self::assertInstanceOf(AutomateEvent::class, $events[0]);
        self::assertSame('start', $events[0]->event);
        self::assertSame(['status' => 'starting'], $events[0]->data);

        self::assertInstanceOf(AutomateEvent::class, $events[1]);
        self::assertSame('complete', $events[1]->event);
        self::assertSame(['result' => 'done'], $events[1]->data);

        $request = $client->getLastRequest();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.tabstack.com/v1/automate', (string) $request->getUri());
        self::assertSame('Bearer test-api-key', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('text/event-stream', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }

    public function test_research_sends_expected_sse_request(): void
    {
        $payload = $this->fixtureJson('requests/agent_research.json');
        $sseBody = $this->fixture('responses/agent_research.sse');

        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $sseBody));

        $stream = $this->makeTabstack($client)->agent()->research(new AgentResearch(
            query: $payload['query'],
            fetchTimeout: $payload['fetch_timeout'],
            mode: ResearchMode::Fast,
            nocache: $payload['nocache'],
        ));

        self::assertInstanceOf(ResearchStream::class, $stream);

        $events = iterator_to_array($stream);

        self::assertCount(2, $events);

        self::assertInstanceOf(ResearchEvent::class, $events[0]);
        self::assertSame(ResearchEventType::Phase, $events[0]->event);
        self::assertSame(['phase' => 'search'], $events[0]->data);

        self::assertInstanceOf(ResearchEvent::class, $events[1]);
        self::assertSame(ResearchEventType::Complete, $events[1]->event);
        self::assertSame(['answer' => 'Done'], $events[1]->data);

        $request = $client->getLastRequest();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.tabstack.com/v1/research', (string) $request->getUri());
        self::assertSame('Bearer test-api-key', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('text/event-stream', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }
}
