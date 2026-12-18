<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A customer reacted to a message or took the reaction back. `data` is `message_id` (`null` when it is not a message we
 * have), `contact_id`, `from`, `user_id`, `username`, `channel`, `emoji` (empty for a reaction taken back), `action`
 * (`added` or `removed`) and `reacted_at`.
 */
final class MessageReaction extends WebhookEvent
{
    public const TYPE = 'message.reaction';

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
