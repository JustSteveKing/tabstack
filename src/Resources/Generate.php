<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Resources;

use JsonException;
use JustSteveKing\Tabstack\Concerns\HasTabstackClient;
use JustSteveKing\Tabstack\Requests\GenerateJson;
use JustSteveKing\Tabstack\Responses\GenerateJsonResponse;
use JustSteveKing\Tools\Http\Enums\Method;

final class Generate
{
    use HasTabstackClient;
    /**
     * Fetches URL content, extracts data, and transforms it using AI based on
     * custom instructions. Use this to generate new content, summaries, or
     * restructured data.
     *
     * @throws JsonException
     */
    public function json(GenerateJson $params): GenerateJsonResponse
    {
        $request = $this->request(
            method: Method::POST,
            uri: '/generate/json',
        )->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody(
                $this->payload(
                    payload: json_encode($params->toArray(), JSON_THROW_ON_ERROR),
                ),
            );
        return GenerateJsonResponse::fromResponse(
            response: $this->sendJson(request: $request),
        );
    }
}
