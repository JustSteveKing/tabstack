<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class ExtractJson
{
    /**
     * @param mixed $jsonSchema JSON schema definition that describes the structure of data to extract.
     * @param string $url URL to fetch and extract data from.
     * @param EffortLevel|null $effort Fetch effort level controlling speed vs. capability tradeoff. "min": fastest, no fallback (1-5s). "standard": balanced with enhanced reliability (default, 3-15s). "max": full browser rendering for JS-heavy sites (15-60s).
     * @param GeoTarget|null $geoTarget Optional geotargeting parameters for proxy request
     * @param bool|null $nocache Bypass cache and force fresh data retrieval.
     */
    public function __construct(
        public mixed $jsonSchema,
        public string $url,
        public ?EffortLevel $effort = null,
        public ?GeoTarget $geoTarget = null,
        public ?bool $nocache = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'json_schema' => $this->jsonSchema,
            'url' => $this->url,
        ];

        if ($this->effort instanceof EffortLevel) {
            $payload['effort'] = $this->effort->value;
        }

        if ($this->geoTarget instanceof GeoTarget) {
            $payload['geo_target'] = $this->geoTarget->toArray();
        }

        if (null !== $this->nocache) {
            $payload['nocache'] = $this->nocache;
        }

        return $payload;
    }
}
