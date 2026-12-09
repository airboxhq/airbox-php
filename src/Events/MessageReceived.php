<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A customer wrote to you. `data` is the inbound message, as `Test::inbound` answers it.
 */
final class MessageReceived extends WebhookEvent
{
    public const TYPE = 'message.received';

    /**
     * @param  array{id: string, name: string}  $workspace
     * @param  array<string, mixed>  $data
     */
    public function __construct(string $type, string $timestamp, array $workspace, array $data)
    {
        parent::__construct($type, $timestamp, $workspace, $data);
    }
}
