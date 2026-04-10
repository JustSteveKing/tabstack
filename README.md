# Tabstack PHP API Library

[![Packagist Version](https://img.shields.io/packagist/v/juststeveking/tabstack)](https://packagist.org/packages/juststeveking/tabstack)

This library provides convenient access to the Tabstack REST API from PHP.

## Installation

```shell
composer require juststeveking/tabstack
```

## Usage

```php
use JustSteveKing\Tabstack\Tabstack;
use JustSteveKing\Tabstack\Requests\AgentAutomate;

$client = Tabstack::make(apiKey: $_ENV['TABSTACK_API_KEY']);

$response = $client->agent()->automate(
    params: new AgentAutomate(
        task: 'Find the top 3 trending repositories and extract their names, descriptions, and star counts',
    ),
);
```

### Request & Response types

All request parameters are typed value objects and all responses are strongly-typed DTOs. You may import and use them directly:

```php
use JustSteveKing\Tabstack\Tabstack;
use JustSteveKing\Tabstack\Requests\ExtractJson;
use JustSteveKing\Tabstack\Responses\ExtractJsonResponse;

$client = Tabstack::make(apiKey: $_ENV['TABSTACK_API_KEY']);

$params = new ExtractJson(
    url: 'https://example.com/products',
    jsonSchema: [
        'type' => 'object',
        'properties' => [
            'name' => ['type' => 'string'],
            'price' => ['type' => 'number'],
        ],
    ],
);

$result = $client->extract()->json(params: $params);
// $result->data — the extracted structured data as an array
```

```php
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;
use JustSteveKing\Tabstack\Responses\ExtractMarkdownResponse;

$result = $client->extract()->markdown(
    params: new ExtractMarkdown(
        url: 'https://example.com/article',
        metadata: true,
    ),
);
// $result->content  — clean Markdown string
// $result->url      — original URL
// $result->metadata — title, description, image (when metadata: true)
```

```php
use JustSteveKing\Tabstack\Requests\GenerateJson;
use JustSteveKing\Tabstack\Responses\GenerateJsonResponse;

$result = $client->generate()->json(
    params: new GenerateJson(
        url: 'https://example.com/article',
        instructions: 'Summarise the article and list key takeaways.',
        jsonSchema: [
            'type' => 'object',
            'properties' => [
                'summary' => ['type' => 'string'],
                'takeaways' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
        ],
    ),
);
// $result->data — AI-transformed structured data
```

### Effort levels

The `extract` and `generate` endpoints accept an optional `EffortLevel` enum that controls the speed vs. capability tradeoff:

```php
use JustSteveKing\Tabstack\Requests\EffortLevel;
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;

$result = $client->extract()->markdown(
    params: new ExtractMarkdown(
        url: 'https://example.com',
        effort: EffortLevel::Max, // Min | Standard | Max
    ),
);
```

| Value | Speed | Behaviour |
|-------|-------|-----------|
| `Min` | 1–5s | Fastest; no JS rendering fallback |
| `Standard` | 3–15s | Balanced reliability (default) |
| `Max` | 15–60s | Full browser rendering for JS-heavy sites |

### Geotargeting

Any request that accepts a `GeoTarget` will route the fetch through a proxy in the specified country (ISO 3166-1 alpha-2):

```php
use JustSteveKing\Tabstack\Requests\ExtractMarkdown;
use JustSteveKing\Tabstack\Requests\GeoTarget;

$result = $client->extract()->markdown(
    params: new ExtractMarkdown(
        url: 'https://example.com',
        geoTarget: new GeoTarget(country: 'GB'),
    ),
);
```

### Agent endpoints (streaming)

`agent()->automate()` and `agent()->research()` always stream via Server-Sent Events and return a raw PSR-7 `ResponseInterface`. You are responsible for reading and parsing the SSE body:

```php
use JustSteveKing\Tabstack\Requests\AgentResearch;
use JustSteveKing\Tabstack\Requests\ResearchMode;

$response = $client->agent()->research(
    params: new AgentResearch(
        query: 'What are the latest advancements in quantum computing?',
        mode: ResearchMode::Balanced,
    ),
);

$body = $response->getBody();
while (! $body->eof()) {
    $line = trim($body->read(4096));
    if (str_starts_with($line, 'data:')) {
        $event = json_decode(substr($line, 5), associative: true);
        // handle $event
    }
}
```

## Requirements

- PHP 8.5 or later
- A PSR-18 HTTP client (e.g. `symfony/http-client`) — discovered automatically via `php-http/discovery`
- A PSR-17 HTTP factory (e.g. `nyholm/psr7`) — included as a dependency

## Semantic versioning

This package generally follows [SemVer](https://semver.org/spec/v2.0.0.html) conventions, though certain backwards-incompatible changes may be released as minor versions:

1. Changes that only affect static types, without breaking runtime behaviour.
2. Changes to library internals which are technically public but not intended or documented for external use.
3. Changes that we do not expect to impact the vast majority of users in practice.

We are keen for your feedback; please open an [issue](https://github.com/juststeveking/tabstack/issues) with questions, bugs, or suggestions.

## Credits

- [Steve McDougall](https://github.com/JustSteveKing)
- [All Contributors](../../contributors)

## LICENSE

The MIT License (MIT). Please see [License File](./LICENSE) for more information.
