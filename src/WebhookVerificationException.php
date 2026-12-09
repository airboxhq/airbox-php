<?php

declare(strict_types=1);

namespace Airbox;

/**
 * A webhook that did not verify: a header is missing, the time is stale or no signature matches. Answer 400.
 */
final class WebhookVerificationException extends \RuntimeException
{
    //
}
