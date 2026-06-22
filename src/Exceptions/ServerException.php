<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for HTTP 5xx responses (a server-side failure at Tabstack).
 */
final class ServerException extends TabstackException {}
