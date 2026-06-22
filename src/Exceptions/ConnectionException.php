<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown when the underlying PSR-18 client fails to complete the request
 * (DNS failure, connection refused, timeout, etc.) before a response arrives.
 */
final class ConnectionException extends TabstackException {}
