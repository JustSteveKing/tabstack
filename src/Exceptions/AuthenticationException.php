<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for HTTP 401 responses (missing or invalid API key).
 */
final class AuthenticationException extends TabstackException {}
