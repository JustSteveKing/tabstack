<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for HTTP 403 responses (the API key cannot access the resource).
 */
final class ForbiddenException extends TabstackException {}
