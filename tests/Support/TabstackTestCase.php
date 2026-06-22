<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Tests\Support;

use Closure;
use Http\Mock\Client;
use JustSteveKing\Tabstack\RetryConfig;
use JustSteveKing\Tabstack\Tabstack;
use Nyholm\Psr7\Uri;
use PHPUnit\Framework\TestCase;

abstract class TabstackTestCase extends TestCase
{
    protected function fixture(string $path): string
    {
        $fullPath = __DIR__ . '/../Fixtures/' . mb_ltrim($path, '/');
        $content = file_get_contents($fullPath);

        self::assertNotFalse($content, sprintf('Fixture not found: %s', $fullPath));

        return $content;
    }

    /**
     * @return array<mixed, mixed>
     */
    protected function fixtureJson(string $path): array
    {
        $decoded = json_decode($this->fixture($path), true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded);

        return $decoded;
    }

    protected function makeTabstack(Client $client, ?RetryConfig $retry = null, ?Closure $sleeper = null): Tabstack
    {
        return new Tabstack(
            apiKey: 'test-api-key',
            client: $client,
            baseUri: new Uri('https://api.tabstack.ai/v1'),
            retry: $retry ?? RetryConfig::disabled(),
            sleeper: $sleeper,
        );
    }
}
