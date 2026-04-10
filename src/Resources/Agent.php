<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Resources;

use JsonException;
use JustSteveKing\Tabstack\Concerns\HasTabstackClient;
use JustSteveKing\Tabstack\Requests\AgentAutomate;
use JustSteveKing\Tabstack\Requests\AgentResearch;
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
    public function automate(AgentAutomate $params): AutomateStream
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

        return new AutomateStream(
            response: $this->tabstack->send(request: $request),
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
    public function research(AgentResearch $params): ResearchStream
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

        return new ResearchStream(
            response: $this->tabstack->send(request: $request),
        );
    }
}
