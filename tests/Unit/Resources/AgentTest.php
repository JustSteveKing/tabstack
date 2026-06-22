<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Unit\Resources;

use Http\Mock\Client;
use JustSteveKing\Tabstack\Requests\AgentAutomate;
use JustSteveKing\Tabstack\Requests\AgentAutomateInput;
use JustSteveKing\Tabstack\Requests\AgentResearch;
use JustSteveKing\Tabstack\Requests\GeoTarget;
use JustSteveKing\Tabstack\Requests\InputField;
use JustSteveKing\Tabstack\Requests\ResearchMode;
use JustSteveKing\Tabstack\Responses\AgentAutomateInputResponse;
use JustSteveKing\Tabstack\Responses\AutomateEvent;
use JustSteveKing\Tabstack\Responses\AutomateResult;
use JustSteveKing\Tabstack\Responses\Payload;
use JustSteveKing\Tabstack\Responses\ResearchEvent;
use JustSteveKing\Tabstack\Responses\ResearchResult;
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
            trustedHostnames: $payload['trusted_hostnames'],
            unsafeMode: $payload['unsafe_mode'],
        ));

        self::assertInstanceOf(AutomateStream::class, $stream);

        $events = iterator_to_array($stream);

        self::assertCount(2, $events);

        self::assertInstanceOf(AutomateEvent::class, $events[0]);
        self::assertSame('start', $events[0]->event);
        self::assertSame('evt-1', $events[0]->id);
        self::assertInstanceOf(Payload::class, $events[0]->data);
        self::assertSame('starting', $events[0]->data->get('status'));

        self::assertInstanceOf(AutomateEvent::class, $events[1]);
        self::assertSame('complete', $events[1]->event);
        self::assertSame('evt-2', $events[1]->id);
        self::assertInstanceOf(Payload::class, $events[1]->data);
        self::assertSame('All done', $events[1]->data->get('finalAnswer'));

        $request = $client->getLastRequest();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.tabstack.ai/v1/automate', (string) $request->getUri());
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
        self::assertSame('searching:start', $events[0]->event);
        self::assertSame('r-1', $events[0]->id);
        self::assertInstanceOf(Payload::class, $events[0]->data);
        self::assertSame('search', $events[0]->data['phase']);

        self::assertInstanceOf(ResearchEvent::class, $events[1]);
        self::assertSame('complete', $events[1]->event);
        self::assertSame('r-2', $events[1]->id);
        self::assertInstanceOf(Payload::class, $events[1]->data);
        self::assertSame('# Findings', $events[1]->data->get('report'));

        $request = $client->getLastRequest();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.tabstack.ai/v1/research', (string) $request->getUri());
        self::assertSame('Bearer test-api-key', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('text/event-stream', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }

    public function test_research_stream_each_processes_every_event(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_research.sse')));

        $seen = [];

        $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'))
            ->each(function (ResearchEvent $event) use (&$seen): void {
                $seen[] = $event->event;
            });

        self::assertSame(['searching:start', 'complete'], $seen);
    }

    public function test_research_stream_collect_returns_all_events(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_research.sse')));

        $events = $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'))->collect();

        self::assertCount(2, $events);
        self::assertContainsOnlyInstancesOf(ResearchEvent::class, $events);
    }

    public function test_research_stream_wait_returns_terminal_event(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_research.sse')));

        $event = $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'))->wait();

        self::assertInstanceOf(ResearchEvent::class, $event);
        self::assertSame('complete', $event->event);
        self::assertInstanceOf(Payload::class, $event->data);
        self::assertSame('# Findings', $event->data->get('report'));
    }

    public function test_automate_stream_wait_returns_terminal_event(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_automate.sse')));

        $event = $this->makeTabstack($client)->agent()->automate(new AgentAutomate(task: 't'))->wait();

        self::assertInstanceOf(AutomateEvent::class, $event);
        self::assertSame('complete', $event->event);
        self::assertInstanceOf(Payload::class, $event->data);
        self::assertSame('All done', $event->data->get('finalAnswer'));
    }

    public function test_research_stream_result_returns_typed_report(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_research.sse')));

        $result = $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'))->result();

        self::assertInstanceOf(ResearchResult::class, $result);
        self::assertSame('# Findings', $result->report);
        self::assertSame('done', $result->message);
        self::assertSame(1700000000, $result->timestamp);
        self::assertSame('fast', $result->metadata->get('mode'));
        self::assertSame(4, $result->metadata->get('totalPagesAnalyzed'));
    }

    public function test_automate_stream_result_returns_typed_result(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_automate.sse')));

        $result = $this->makeTabstack($client)->agent()->automate(new AgentAutomate(task: 't'))->result();

        self::assertInstanceOf(AutomateResult::class, $result);
        self::assertTrue($result->success);
        self::assertSame('All done', $result->finalAnswer);
        self::assertNotNull($result->stats);
        self::assertSame(3, $result->stats->iterations);
        self::assertSame(1200, $result->stats->durationMs);
        self::assertSame(5, $result->stats->actionCount);
    }

    public function test_stream_exposes_last_event_id(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_research.sse')));

        $stream = $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'));
        $stream->collect();

        self::assertSame('r-2', $stream->lastEventId());
    }

    public function test_research_can_resume_with_last_event_id(): void
    {
        $client = new Client();
        $client->addResponse(new Response(status: 200, headers: ['Content-Type' => 'text/event-stream'], body: $this->fixture('responses/agent_research.sse')));

        $this->makeTabstack($client)->agent()->research(new AgentResearch(query: 'q'), lastEventId: 'r-1');

        self::assertSame('r-1', $client->getLastRequest()->getHeaderLine('Last-Event-ID'));
    }

    public function test_automate_input_sends_expected_request_and_maps_response(): void
    {
        $payload = $this->fixtureJson('requests/agent_automate_input.json');
        $responseBody = $this->fixture('responses/agent_automate_input.json');

        $client = new Client();
        $client->addResponse(new Response(status: 202, headers: ['Content-Type' => 'application/json'], body: $responseBody));

        $response = $this->makeTabstack($client)->agent()->automateInput(new AgentAutomateInput(
            requestId: 'req_123',
            fields: [
                new InputField(ref: $payload['fields'][0]['ref'], value: $payload['fields'][0]['value']),
                new InputField(ref: $payload['fields'][1]['ref'], value: $payload['fields'][1]['value']),
            ],
            cancelled: $payload['cancelled'],
        ));

        self::assertInstanceOf(AgentAutomateInputResponse::class, $response);
        self::assertSame('accepted', $response->status);

        $request = $client->getLastRequest();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.tabstack.ai/v1/automate/req_123/input', (string) $request->getUri());
        self::assertSame('Bearer test-api-key', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));

        $sentBody = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame($payload, $sentBody);
    }
}
