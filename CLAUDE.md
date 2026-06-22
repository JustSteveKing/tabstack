# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
composer lint    # Check formatting (Pint, test mode — no file changes)
composer pint    # Auto-format code in-place
composer stan    # PHPStan static analysis (level 10)
composer test    # PHPUnit with testdox
```

Run all checks before committing: `composer lint && composer stan && composer test`

## Architecture

Tabstack is a PHP 8.5+ SDK for the Tabstack REST API (`https://api.tabstack.ai/v1`), built on PSR-7/PSR-17/PSR-18 standards.

**Entry point**: `Tabstack::make(string $apiKey, ?string $baseUri = null, ?ClientInterface $client = null, ?RetryConfig $retry = null)` — auto-discovers a PSR-18 client (unless one is injected), wraps it in a PluginClient, and returns the facade. `$baseUri` defaults to `Tabstack::DEFAULT_BASE_URI`; inject `$client` to configure timeouts. Resource instances are obtained via `->agent()`, `->extract()`, `->generate()`.

**Transport**: `Tabstack::send(RequestInterface $request)` is the single HTTP dispatch point. Resources never call the HTTP client directly; they build a PSR-7 request and delegate to this method. `send()` throws on any non-2xx response and wraps PSR-18 transport failures — see error handling below. Every request carries `User-Agent: tabstack-php/{Tabstack::VERSION}` (added in `request()`).

**Retries** (`RetryConfig`): `send()` retries inside a loop — `RateLimitException` (429, honors `Retry-After`) and `ConnectionException` always, `ServerException` (5xx) only when `retryServerErrors` is set; non-429 4xx never retry. Delay is `Retry-After` when present, else exponential backoff (`baseDelayMs * 2^attempt`, capped at `maxDelayMs`). Default `maxRetries` is 2. The sleep is injectable via the `Tabstack` constructor's `$sleeper` closure (tests pass a no-op); `RetryConfig::disabled()` turns retries off.

**Error handling** (`src/Exceptions/`): `send()` throws a `TabstackException` subclass for non-2xx responses, mapped by status in `TabstackException::fromResponse()` — `BadRequestException` (400), `AuthenticationException` (401), `ForbiddenException` (403), `NotFoundException` (404), `ValidationException` (422), `RateLimitException` (429, exposes `retryAfter`), `ClientException` (other 4xx), `ServerException` (5xx). Transport-level failures (`ClientExceptionInterface`) are wrapped in `ConnectionException`. Every exception carries `statusCode` + decoded `body`; the API error shape is `{"error": "message"}`. This guard covers SSE endpoints too (the error is thrown before the stream is returned).

**Shared logic** lives in `src/Concerns/HasTabstackClient.php`:
- `request(Method $method, string $uri)` — builds a PSR-7 request and auto-injects `Authorization: Bearer {apiKey}`
- `payload(string $json)` — wraps a JSON string in a PSR-7 stream
- `sendJson(RequestInterface)` — sends and wraps the response in a `ResponseContract` (from `juststeveking/sdk-tools`)

**Adding a new endpoint** follows this pattern:
1. `src/Requests/` — `final readonly` class with typed constructor properties and a `toArray(): array` method
2. `src/Responses/` — `final readonly` class with a static `fromResponse(ResponseContract $response)` factory
3. `src/Resources/` — method that calls `$this->request(...)`, sets headers/body, calls `$this->tabstack->send()`, and maps to the response DTO
4. `tests/Unit/Resources/` — use `TabstackTestCase`, mock `Http\Mock\Client`, load fixtures from `tests/Fixtures/`

**Agent endpoints** (`automate`, `research`) return typed SSE stream objects from `src/Sse/` rather than response DTOs. `Agent::automate()` returns `AutomateStream`, `Agent::research()` returns `ResearchStream` — both wrap `SseStream`, implement `IteratorAggregate`, and yield typed events (`AutomateEvent`, `ResearchEvent`). These resources send with `Accept: text/event-stream`. `Agent::automateInput()` answers the interactive form-data requests an automate stream emits when `interactive: true`.

**SSE parsing** (`src/Sse/SseStream.php`) reads the PSR-7 body incrementally (8 KB chunks, splitting on the `\r?\n\r?\n` event boundary) so events are yielded as they arrive rather than after the stream closes. Real-time delivery still depends on the discovered PSR-18 client not buffering. It also parses the spec's sticky `id:` field — events carry the current `id`, and `SseStream::lastEventId()` exposes the latest. Both typed streams expose `each(callable)`, `collect(): array`, `wait(): ?Event` (consumes until a terminal event — `complete`/`error`, plus `done` for automate), `result(): ?Result` (typed terminal payload), and `lastEventId(): ?string`. `agent()->automate()`/`research()` accept a `?string $lastEventId` to resume via the `Last-Event-ID` header.

**Event payloads**: `AutomateEvent::$data` / `ResearchEvent::$data` are `mixed`. Object payloads are wrapped in `Responses\Payload` (immutable, `ArrayAccess` + `get()`/`has()`/`toArray()`); scalars/null pass through unwrapped. There is intentionally no typed DTO per event *type* — the event set is open-ended. The terminal `complete` event is the exception: `result()` maps it to `ResearchResult` (typed `report`/`message`/`timestamp` + `Payload` metadata) or `AutomateResult` (`success`/`finalAnswer`/`AutomateStats`/`AutomateError`).

## Code Conventions

- Every file must declare `strict_types=1`
- All request/response DTOs are `final readonly` classes
- Enums (`EffortLevel`, `ResearchMode`, `MarkdownContent`) for constrained values
- HTTP method constants come from `JustSteveKing\Tools\Http\Enums\Method`
- `json_encode(..., JSON_THROW_ON_ERROR)` always — never silent JSON failures
- Null fields are omitted from `toArray()` output (conditional inclusion)
- Yoda-style comparisons (`"value" === $var`), `===`/`!==` only, arrow functions preferred
- PHPStan level 10: full type coverage required; `mixed` only where the payload is genuinely untyped (JSON schemas, open-ended SSE event data)
