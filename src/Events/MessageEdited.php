<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A customer edited a message. `data` is `id` of the message that was edited, `contact_id`, `from`, `user_id`,
 * `username`, `channel`, the new `text`, `edit_count` (this edit included) and `edited_at`.
 */
final class MessageEdited extends WebhookEvent
{
    public const TYPE = 'message.edited';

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
