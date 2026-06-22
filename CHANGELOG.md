# Changelog

All notable changes to `tabstack` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `Agent::automateInput()` to answer interactive form-data requests during automate tasks, with the `AgentAutomateInput` and `InputField` request objects.
- `ExtractMarkdown` `content` option (`MarkdownContent::Main` / `MarkdownContent::Full`).
- `AgentAutomate` `trustedHostnames` and `unsafeMode` parameters.
- Typed, iterable SSE streams (`AutomateStream`, `ResearchStream`) with `each()`, `collect()`, `wait()`, and `result()` helpers; the underlying `SseStream` now parses the body incrementally.
- Typed terminal-event results: `ResearchResult` and `AutomateResult` (with `AutomateStats`/`AutomateError`), via `$stream->result()`.
- SSE `id` support: events expose `$event->id`, streams expose `lastEventId()`, and `agent()->automate()/research()` accept a `lastEventId` argument to resume via the `Last-Event-ID` header.
- `Payload` wrapper for object event data (accessor + `ArrayAccess`).
- Exception hierarchy (`TabstackException` and subclasses) thrown on non-2xx responses and transport failures, each exposing `statusCode` and the decoded `body`.
- Configurable `Tabstack::make()` (custom base URI, injectable PSR-18 client, retry configuration).
- Automatic retries via `RetryConfig` — honours `Retry-After` on 429, exponential backoff otherwise, with opt-in 5xx retries.
- `User-Agent: tabstack-php/{version}` header on every request.

### Changed

- Base URI corrected to `https://api.tabstack.ai/v1`.

### Removed

- `ResearchEventType` enum; `ResearchEvent::$event` is now a string to match the open-ended SSE event set.
