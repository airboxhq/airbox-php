<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A message of the workspace changed status. `data` is the message, as `Messages::get` answers it.
 */
final class MessageStatus extends WebhookEvent
{
    public const TYPE = 'message.status';

    /**
     * @param  array{id: string, name: string}  $workspace
     * @param  array<string, mixed>  $data
     * @param  'test'|'live'|null  $mode
     */
    public function __construct(string $type, string $timestamp, array $workspace, array $data, ?string $mode = null, string $id = '')
    {
        parent::__construct($type, $timestamp, $workspace, $data, $mode, $id);
    }
}
