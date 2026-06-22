<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for HTTP 404 responses (the requested resource does not exist).
 */
final class NotFoundException extends TabstackException {}
