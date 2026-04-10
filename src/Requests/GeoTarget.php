<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class GeoTarget
{
    /**
     * @param string|null $country Country code using ISO 3166-1 alpha-2 standard (2 letters, e.g., "US", "GB", "JP"). See: https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2
     */
    public function __construct(
        public ?string $country = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [];

        if (null !== $this->country) {
            $data['country'] = $this->country;
        }

        return $data;
    }
}
