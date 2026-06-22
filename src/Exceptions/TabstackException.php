<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

use JsonException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

class TabstackException extends RuntimeException
{
    /**
     * @param array<array-key, mixed> $body Decoded error response body.
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly array $body = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * Build the most specific exception for a non-2xx response.
     */
    public static function fromResponse(ResponseInterface $response): self
    {
        $statusCode = $response->getStatusCode();
        $body = self::decode($response);
        $error = $body['error'] ?? null;
        $message = is_string($error) && '' !== $error
            ? $error
            : ('' !== $response->getReasonPhrase() ? $response->getReasonPhrase() : 'Tabstack API error');

        return match (true) {
            400 === $statusCode => new BadRequestException($message, $statusCode, $body),
            401 === $statusCode => new AuthenticationException($message, $statusCode, $body),
            403 === $statusCode => new ForbiddenException($message, $statusCode, $body),
            404 === $statusCode => new NotFoundException($message, $statusCode, $body),
            422 === $statusCode => new ValidationException($message, $statusCode, $body),
            429 === $statusCode => new RateLimitException($message, $statusCode, $body, self::retryAfter($response)),
            $statusCode >= 500 => new ServerException($message, $statusCode, $body),
            $statusCode >= 400 => new ClientException($message, $statusCode, $body),
            default => new self($message, $statusCode, $body),
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function decode(ResponseInterface $response): array
    {
        $raw = $response->getBody()->getContents();

        if ('' === $raw) {
            return [];
        }

        try {
            $decoded = json_decode($raw, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    private static function retryAfter(ResponseInterface $response): ?int
    {
        $header = $response->getHeaderLine('Retry-After');

        return is_numeric($header) ? (int) $header : null;
    }
}
