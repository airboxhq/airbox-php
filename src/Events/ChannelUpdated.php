<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A channel changed. `data` is the channel, as `Channels::list` answers it.
 */
final class ChannelUpdated extends WebhookEvent
{
    public const TYPE = 'channel.updated';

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
