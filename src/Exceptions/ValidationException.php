<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for HTTP 422 responses (the request was well-formed but rejected).
 */
final class ValidationException extends TabstackException {}
