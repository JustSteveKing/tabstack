<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

use JustSteveKing\Tools\Contracts\Http\ResponseContract;

final readonly class ExtractMarkdownResponse
{
    /**
     * @param string $content The markdown content (includes metadata as YAML frontmatter by default.
     * @param string $url The URL that was converted to markdown.
     * @param ExtractMarkdownMetadata|null $metadata Extracted metadata from the page (only included when metadata parameter is true).
     */
    public function __construct(
        public string $content,
        public string $url,
        public ?ExtractMarkdownMetadata $metadata = null,
    ) {}

    public static function fromResponse(ResponseContract $response): self
    {
        $data = $response->json();

        return new self(
            content: is_string($data['content'] ?? null) ? $data['content'] : '',
            url: is_string($data['url'] ?? null) ? $data['url'] : '',
            metadata: is_array($data['metadata'] ?? null)
                ? ExtractMarkdownMetadata::fromArray($data['metadata'])
                : null,
        );
    }
}
