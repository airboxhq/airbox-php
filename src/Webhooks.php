<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Webhooks: check the calls Airbox sends to your address.
 */
final class Webhooks
{
    /**
     * The same as `Webhook::verify`.
     *
     * @param  array<string, string|list<string>>  $headers
     *
     * @throws WebhookVerificationException When the webhook is not genuine or not fresh.
     * @throws \InvalidArgumentException When no valid secret is set.
     */
    public function verify(string $payload, array $headers, ?string $secret = null, int $tolerance = 300): WebhookEvent
    {
        return Webhook::verify($payload, $headers, $secret, $tolerance);
    }
}
