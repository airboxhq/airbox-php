<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A message was refused. `data` is the message, as `Messages::get` answers it.
 */
final class MessageRefused extends WebhookEvent
{
    public const TYPE = 'message.refused';

    /**
     * @param  array{id: string, name: string}  $workspace
     * @param  array<string, mixed>  $data
     */
    public function __construct(string $type, string $timestamp, array $workspace, array $data)
    {
        parent::__construct($type, $timestamp, $workspace, $data);
    }
}
