<?php

declare(strict_types=1);

namespace Airbox;

/**
 * A request the API refused, or one that never reached it. `errorCode` is the API's own code, such as
 * `outside_window`, and `requestId` is what to quote to support.
 */
final class AirboxException extends \RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 0,
        public readonly ?string $requestId = null,
    ) {
        parent::__construct($message, $status);
    }
}
