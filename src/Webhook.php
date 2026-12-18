<?php

declare(strict_types=1);

namespace Airbox;

use Airbox\Events\ChannelUpdated;
use Airbox\Events\MessageEdited;
use Airbox\Events\MessageReaction;
use Airbox\Events\MessageReceived;
use Airbox\Events\MessageRefused;
use Airbox\Events\MessageStatus;
use Airbox\Events\WebhookTest;

/**
 * Checks the webhooks Airbox sends you. It needs no API key, only the signing secret of the webhook.
 */
final class Webhook
{
    /**
     * Checks a webhook's Standard Webhooks signature and returns the typed event.
     * Pass the raw body exactly as received, never re-encoded JSON.
     *
     * @param  string  $payload  The raw request body.
     * @param  array<string, string|list<string>>  $headers  The request headers, as an array or as PSR-7 gives them. Names may be in any case.
     * @param  string|null  $secret  The `whsec_` signing secret. Defaults to `AIRBOX_WEBHOOK_SECRET` from the environment.
     * @param  int  $tolerance  How many seconds the timestamp may be off your clock.
     *
     * @throws WebhookVerificationException When the webhook is not genuine or not fresh.
     * @throws \InvalidArgumentException When no valid secret is set.
     */
    public static function verify(string $payload, array $headers, ?string $secret = null, int $tolerance = 300): WebhookEvent
    {
        $key = self::key($secret ?? (string) getenv('AIRBOX_WEBHOOK_SECRET'));

        $id = self::header($headers, 'webhook-id');
        $timestamp = self::header($headers, 'webhook-timestamp');
        $signatures = self::header($headers, 'webhook-signature');

        if ($id === '' || $timestamp === '' || $signatures === '' || ! ctype_digit($timestamp)) {
            throw new WebhookVerificationException('The webhook headers are missing or malformed.');
        }

        if (abs(time() - (int) $timestamp) > $tolerance) {
            throw new WebhookVerificationException('The webhook timestamp is outside the tolerance.');
        }

        $expected = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$payload, $key, true));
        $genuine = false;

        foreach (explode(' ', $signatures) as $candidate) {
            [$version, $signature] = array_pad(explode(',', $candidate, 2), 2, '');

            if ($version === 'v1' && hash_equals($expected, $signature)) {
                $genuine = true;
            }
        }

        if (! $genuine) {
            throw new WebhookVerificationException('No webhook signature matches.');
        }

        try {
            $event = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new WebhookVerificationException('The webhook body is not JSON.');
        }

        if (! is_array($event) || ! is_string($event['type'] ?? null)) {
            throw new WebhookVerificationException('The webhook body is not an event.');
        }

        $class = match ($event['type']) {
            MessageReceived::TYPE => MessageReceived::class,
            MessageReaction::TYPE => MessageReaction::class,
            MessageEdited::TYPE => MessageEdited::class,
            MessageStatus::TYPE => MessageStatus::class,
            MessageRefused::TYPE => MessageRefused::class,
            ChannelUpdated::TYPE => ChannelUpdated::class,
            WebhookTest::TYPE => WebhookTest::class,
            default => WebhookEvent::class,
        };

        return new $class(
            $event['type'],
            (string) ($event['timestamp'] ?? ''),
            is_array($event['workspace'] ?? null) ? $event['workspace'] : [],
            is_array($event['data'] ?? null) ? $event['data'] : [],
            is_string($event['mode'] ?? null) ? $event['mode'] : null,
            $id,
        );
    }

    private static function key(string $secret): string
    {
        if ($secret === '') {
            throw new \InvalidArgumentException('Set AIRBOX_WEBHOOK_SECRET to the signing secret of your webhook, it starts with whsec_.');
        }

        $key = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);

        if ($key === false || $key === '') {
            throw new \InvalidArgumentException('The webhook signing secret is not valid. Copy it again from the Airbox area, it starts with whsec_.');
        }

        return $key;
    }

    /**
     * @param  array<array-key, mixed>  $headers
     */
    private static function header(array $headers, string $name): string
    {
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === $name) {
                return (string) (is_array($value) ? ($value[array_key_first($value)] ?? '') : $value);
            }
        }

        return '';
    }
}
