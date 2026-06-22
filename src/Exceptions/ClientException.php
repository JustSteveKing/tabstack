<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Exceptions;

/**
 * Thrown for 4xx responses without a more specific exception (e.g. 408, 409).
 */
final class ClientException extends TabstackException {}
