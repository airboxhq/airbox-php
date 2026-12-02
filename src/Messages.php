<?php

declare(strict_types=1);

namespace Airbox;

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
     * @param  array<string, mixed>  $params  The body of `POST /v1/messages` as the API names it: `to`, `channel`, `type` and its content, sent as given.
     * @param  array{idempotency_key?: string}  $options  The same key never sends twice.
     * @return array<string, mixed> The message, with its id and status.
     */
    public function send(array $params, array $options = []): array
    {
        return $this->client->request('POST', '/messages', $params, Keys::idempotency($options));
    }

    /**
     * A text message. `channel` `auto` answers on the channel the customer last wrote on.
     *
     * @param  array{to: string, body: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendText(array $params, array $options = []): array
    {
        return $this->send([
            'to' => $params['to'],
            'channel' => $params['channel'] ?? 'auto',
            'type' => 'text',
            'text' => ['body' => $params['body']],
        ], $options);
    }

    /**
     * An image, by `url` or by `mediaId`, with an optional `caption`.
     *
     * @param  array{to: string, url?: string, mediaId?: string, media_id?: string, caption?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendImage(array $params, array $options = []): array
    {
        return $this->sendMedia('image', $params, $options, true);
    }

    /**
     * A video, by `url` or by `mediaId`, with an optional `caption`.
     *
     * @param  array{to: string, url?: string, mediaId?: string, media_id?: string, caption?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendVideo(array $params, array $options = []): array
    {
        return $this->sendMedia('video', $params, $options, true);
    }

    /**
     * An audio file, by `url` or by `mediaId`.
     *
     * @param  array{to: string, url?: string, mediaId?: string, media_id?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendAudio(array $params, array $options = []): array
    {
        return $this->sendMedia('audio', $params, $options, false);
    }

    /**
     * A voice message, by `url` or by `mediaId`.
     *
     * @param  array{to: string, url?: string, mediaId?: string, media_id?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendVoice(array $params, array $options = []): array
    {
        return $this->sendMedia('voice', $params, $options, false);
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

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function sendMedia(string $type, array $params, array $options, bool $caption): array
    {
        $part = array_filter([
            'url' => $params['url'] ?? null,
            'media_id' => $params['mediaId'] ?? $params['media_id'] ?? null,
            'caption' => $caption ? ($params['caption'] ?? null) : null,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->send([
            'to' => $params['to'],
            'channel' => $params['channel'] ?? 'auto',
            'type' => $type,
            $type => $part,
        ], $options);
    }
}
