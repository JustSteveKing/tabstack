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

Tabstack is a PHP 8.5+ SDK for the Tabstack REST API (`https://api.tabstack.com/v1`), built on PSR-7/PSR-17/PSR-18 standards.

**Entry point**: `Tabstack::make(string $apiKey)` — auto-discovers a PSR-18 client, wraps it in a PluginClient, and returns the facade. Resource instances are obtained via `->agent()`, `->extract()`, `->generate()`.

**Transport**: `Tabstack::send(RequestInterface $request)` is the single HTTP dispatch point. Resources never call the HTTP client directly; they build a PSR-7 request and delegate to this method.

**Shared logic** lives in `src/Concerns/HasTabstackClient.php`:
- `request(Method $method, string $uri)` — builds a PSR-7 request and auto-injects `Authorization: Bearer {apiKey}`
- `payload(string $json)` — wraps a JSON string in a PSR-7 stream
- `sendJson(RequestInterface)` — sends and wraps the response in a `ResponseContract` (from `juststeveking/sdk-tools`)

**Adding a new endpoint** follows this pattern:
1. `src/Requests/` — `final readonly` class with typed constructor properties and a `toArray(): array` method
2. `src/Responses/` — `final readonly` class with a static `fromResponse(ResponseContract $response)` factory
3. `src/Resources/` — method that calls `$this->request(...)`, sets headers/body, calls `$this->tabstack->send()`, and maps to the response DTO
4. `tests/Unit/Resources/` — use `TabstackTestCase`, mock `Http\Mock\Client`, load fixtures from `tests/Fixtures/`

**Agent endpoints** (`automate`, `research`) return SSE streams (`ResponseInterface` directly) rather than typed response DTOs. No SSE parser exists yet.

## Code Conventions

- Every file must declare `strict_types=1`
- All request/response DTOs are `final readonly` classes
- Enums (`EffortLevel`, `ResearchMode`, `ResearchEventType`) for constrained values
- HTTP method constants come from `JustSteveKing\Tools\Http\Enums\Method`
- `json_encode(..., JSON_THROW_ON_ERROR)` always — never silent JSON failures
- Null fields are omitted from `toArray()` output (conditional inclusion)
- Yoda-style comparisons (`"value" === $var`), `===`/`!==` only, arrow functions preferred
- PHPStan level 10: no `mixed` types, full type coverage required
