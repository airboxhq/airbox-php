<?php

declare(strict_types=1);

namespace Outbox;

/**
 * Messages: send one to a customer on WhatsApp or Instagram, and read one back with its status.
 */
final class Messages
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Sends a text, a template, an image or a voice message.
     *
     * @param  array<string, mixed>  $params  The body of `POST /v1/messages`: `to`, `channel`, `type` and its content.
     * @param  array{idempotency_key?: string}  $options  The same key never sends twice.
     * @return array<string, mixed> The message, with its id and status.
     */
    public function send(array $params, array $options = []): array
    {
        $headers = isset($options['idempotency_key']) ? ['Idempotency-Key' => $options['idempotency_key']] : [];

        return $this->client->request('POST', '/messages', $params, $headers);
    }

    /**
     * A message by its id, with its current status.
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/messages/'.rawurlencode($id));
    }
}
