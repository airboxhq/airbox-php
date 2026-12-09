<?php

declare(strict_types=1);

namespace Airbox;

/**
 * A verified webhook event. A `type` this version does not know comes back as this class, with `data` as it came.
 * The known types are the subclasses in `Airbox\Events`.
 */
class WebhookEvent
{
    /**
     * @param  string  $type  What happened, such as `message.received`.
     * @param  string  $timestamp  When the event happened. The `webhook-timestamp` header is when this try was sent.
     * @param  array{id: string, name: string}  $workspace
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly string $type,
        public readonly string $timestamp,
        public readonly array $workspace,
        public readonly array $data,
    ) {
        //
    }
}
