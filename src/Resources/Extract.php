<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Resources;

use JsonException;
use JustSteveKing\Tabstack\Concerns\HasTabstackClient;
use JustSteveKing\Tabstack\Requests\ExtractJson;
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;
use JustSteveKing\Tabstack\Responses\ExtractJsonResponse;
use JustSteveKing\Tabstack\Responses\ExtractMarkdownResponse;
use JustSteveKing\Tools\Http\Enums\Method;

final class Extract
{
    use HasTabstackClient;
    /**
     * Fetches a URL and extracts structured data according to a provided JSON schema.
     *
     * @throws JsonException
     */
    public function json(ExtractJson $params): ExtractJsonResponse
    {
        $request = $this->request(
            method: Method::POST,
            uri: '/extract/json',
        )->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody(
                $this->payload(
                    payload: json_encode($params->toArray(), JSON_THROW_ON_ERROR),
                ),
            );
        return ExtractJsonResponse::fromResponse(
            response: $this->sendJson(request: $request),
        );
    }
    /**
     * Fetches a URL and converts its HTML content to clean Markdown format
     * with optional metadata extraction.
     *
     * @throws JsonException
     */
    public function markdown(ExtractMarkdown $params): ExtractMarkdownResponse
    {
        $request = $this->request(
            method: Method::POST,
            uri: '/extract/markdown',
        )->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody(
                $this->payload(
                    payload: json_encode($params->toArray(), JSON_THROW_ON_ERROR),
                ),
            );
        return ExtractMarkdownResponse::fromResponse(
            response: $this->sendJson(request: $request),
        );
    }
}
