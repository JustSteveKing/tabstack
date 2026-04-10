<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class GenerateJson
{
    /**
     * @param string $instructions Instructions describing how to transform the data. Maximum 20,000 characters.
     * @param mixed $jsonSchema JSON schema defining the structure of the transformed output
     * @param string $url URL to fetch content from
     * @param EffortLevel|null $effort Fetch effort level controlling speed vs. capability tradeoff. "min": fastest, no fallback (1-5s). "standard": balanced with enhanced reliability (default, 3-15s). "max": full browser rendering for JS-heavy sites (15-60s).
     * @param GeoTarget|null $geoTarget Optional geotargeting parameters for proxy requests
     * @param bool|null $nocache Bypass cache and force fresh data retrieval
     */
    public function __construct(
        public string $instructions,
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
            'instructions' => $this->instructions,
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
