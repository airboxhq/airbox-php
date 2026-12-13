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
     * @param  'test'|'live'|null  $mode  `test` for the simulator and the test event, `live` for real channels, null on
     *                                  events sent before 12 December 2026.
     * @param  string  $id  The event's `webhook-id`, the same on every retry, so skip an id you have handled.
     */
    public function __construct(
        public readonly string $type,
        public readonly string $timestamp,
        public readonly array $workspace,
        public readonly array $data,
        public readonly ?string $mode = null,
        public readonly string $id = '',
    ) {
        //
    }
}
