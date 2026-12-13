<?php

declare(strict_types=1);

namespace Airbox\Events;

use Airbox\WebhookEvent;

/**
 * Sent when you test the webhook address. Nothing to act on.
 */
final class WebhookTest extends WebhookEvent
{
    public const TYPE = 'webhook.test';

    /**
     * @param  array{id: string, name: string}  $workspace
     * @param  array{message: string}  $data
     * @param  'test'|'live'|null  $mode
     */
    public function __construct(string $type, string $timestamp, array $workspace, array $data, ?string $mode = null, string $id = '')
    {
        parent::__construct($type, $timestamp, $workspace, $data, $mode, $id);
    }
}
