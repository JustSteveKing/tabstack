<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class ExtractMarkdown
{
    /**
     * @param string $url URL to fetch and convert to markdown.
     * @param MarkdownContent|null $content Content scope to convert. "main": main article content only (default). "full": the entire page.
     * @param EffortLevel|null $effort Fetch effort level controlling speed vs. capability tradeoff. "min": fastest, no fallback (1-5s). "standard": balanced with enhanced reliability (default, 3-15s). "max": full browser rendering for JS-heavy sites (15-60s).
     * @param GeoTarget|null $geoTarget Optional geotargeting parameters for proxy requests
     * @param bool|null $metadata Include extracted metadata (Open Graph and HTML metadata) as a separate field in the response
     * @param bool|null $nocache Bypass cache and force fresh data retrieval
     */
    public function __construct(
        public string $url,
        public ?MarkdownContent $content = null,
        public ?EffortLevel $effort = null,
        public ?GeoTarget $geoTarget = null,
        public ?bool $metadata = null,
        public ?bool $nocache = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = ['url' => $this->url];

        if ($this->content instanceof MarkdownContent) {
            $payload['content'] = $this->content->value;
        }

        if ($this->effort instanceof EffortLevel) {
            $payload['effort'] = $this->effort->value;
        }

        if ($this->geoTarget instanceof GeoTarget) {
            $payload['geo_target'] = $this->geoTarget->toArray();
        }

        if (null !== $this->metadata) {
            $payload['metadata'] = $this->metadata;
        }

        if (null !== $this->nocache) {
            $payload['nocache'] = $this->nocache;
        }

        return $payload;
    }
}
