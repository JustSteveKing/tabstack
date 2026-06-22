<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Resources;

use JsonException;
use JustSteveKing\Tabstack\Concerns\HasTabstackClient;
use JustSteveKing\Tabstack\Requests\AgentAutomate;
use JustSteveKing\Tabstack\Requests\AgentAutomateInput;
use JustSteveKing\Tabstack\Requests\AgentResearch;
use JustSteveKing\Tabstack\Responses\AgentAutomateInputResponse;
use JustSteveKing\Tabstack\Sse\AutomateStream;
use JustSteveKing\Tabstack\Sse\ResearchStream;
use JustSteveKing\Tools\Http\Enums\Method;

final class Agent
{
    use HasTabstackClient;

    /**
     * Execute AI-powered browser automation tasks using natural language with
     * optional geotargeting. Always streams via Server-Sent Events (SSE).
     *
     * @throws JsonException
     */
    public function automate(AgentAutomate $params, ?string $lastEventId = null): AutomateStream
    {
        $request = $this->request(
            method: Method::POST,
            uri: '/automate',
        )->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'text/event-stream')
            ->withBody(
                $this->payload(
                    payload: json_encode($params->toArray(), JSON_THROW_ON_ERROR),
                ),
            );

        if (null !== $lastEventId) {
            $request = $request->withHeader('Last-Event-ID', $lastEventId);
        }

        return new AutomateStream(
            response: $this->tabstack->send(request: $request),
        );
    }

    /**
     * Submit a response to an interactive form-data request emitted during an
     * automate task (interactive mode). Supply field values or cancel the request.
     *
     * Input requests expire after 2 minutes; the API returns 410 Gone once
     * expired or already answered.
     *
     * @throws JsonException
     */
    public function automateInput(AgentAutomateInput $params): AgentAutomateInputResponse
    {
        $request = $this->request(
            method: Method::POST,
            uri: '/automate/' . $params->requestId . '/input',
        )->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody(
                $this->payload(
                    payload: json_encode($params->toArray(), JSON_THROW_ON_ERROR),
                ),
            );

        return AgentAutomateInputResponse::fromResponse(
            response: $this->sendJson(request: $request),
        );
    }

    /**
     * Execute AI-powered research queries that search the web, analyze sources,
     * and synthesize comprehensive answers. Always streams via Server-Sent Events (SSE).
     *
     * Modes: fast (minimal searches) · balanced (default, multiple iterations)
     *
     * @throws JsonException
     */
    public function research(AgentResearch $params, ?string $lastEventId = null): ResearchStream
    {
        $request = $this->request(
            method: Method::POST,
            uri: '/research',
        )->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'text/event-stream')
            ->withBody(
                $this->payload(
                    payload: json_encode($params->toArray(), JSON_THROW_ON_ERROR),
                ),
            );

        if (null !== $lastEventId) {
            $request = $request->withHeader('Last-Event-ID', $lastEventId);
        }

        return new ResearchStream(
            response: $this->tabstack->send(request: $request),
        );
    }
}
