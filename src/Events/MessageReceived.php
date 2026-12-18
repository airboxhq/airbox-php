<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * A customer wrote to you. `data` is the inbound message, as `Test::inbound` answers it. Its `type` names the key that
 * holds what they sent: `text`, a file under `voice`, `audio`, `image`, `video` or `document`, a `location`, a tap on a
 * button as `button_reply` or a choice in a list as `list_reply`, each of the last two with the `reply_to` it answers.
 * A document, a location, a tap and a choice keep a label or title in `text.body` too. A WhatsApp customer who shared no
 * number has `from` `null` and a `user_id`, which `to` takes to answer them, and maybe a `username`. `reply_to` is `null` or the Instagram story the message answers, as `type`
 * `story`, `id` and `url` (`null` when Meta sent none). `edited_at` is when the customer last edited the message, `null`
 * when they never did, and `text.body` then holds the new text.
 */
final class MessageReceived extends WebhookEvent
{
    public const TYPE = 'message.received';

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
