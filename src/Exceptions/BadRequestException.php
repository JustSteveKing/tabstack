<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for HTTP 400 responses (malformed or missing required parameters).
 */
final class BadRequestException extends TabstackException {}
