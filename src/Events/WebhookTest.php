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
     */
    public function __construct(string $type, string $timestamp, array $workspace, array $data)
    {
        parent::__construct($type, $timestamp, $workspace, $data);
    }
}
