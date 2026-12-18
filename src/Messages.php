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
     * Sends any message, the body as the API takes it.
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
     * A text message. `channel` `auto` answers on the channel the customer last wrote on. `to` is an E.164 number, the
     * `user_id` of a WhatsApp customer who shared no number (such as `KZ.13491208655302741918`) or an Instagram address.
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
     * A document, by `url` or by `mediaId`, with the `filename` the customer sees and an optional `caption`.
     *
     * @param  array{to: string, url?: string, mediaId?: string, media_id?: string, filename?: string, caption?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendDocument(array $params, array $options = []): array
    {
        return $this->sendMedia('document', $params, $options, true);
    }

    /**
     * A text with up to 3 reply buttons. A tap comes back in `message.received` as `button_reply`.
     *
     * @param  array{to: string, body: string, options: list<array{id: string, title: string}>, header?: string, footer?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendButtons(array $params, array $options = []): array
    {
        return $this->sendContent('buttons', ['header', 'body', 'footer', 'options'], $params, $options);
    }

    /**
     * A list that opens from its `button`, in `sections` of `rows`, up to 10 rows in all. A choice comes back as
     * `list_reply`. WhatsApp only.
     *
     * @param  array{to: string, body: string, button: string, sections: list<array{title: string, rows: list<array{id: string, title: string, description?: string}>}>, header?: string, footer?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendList(array $params, array $options = []): array
    {
        return $this->sendContent('list', ['header', 'body', 'footer', 'button', 'sections'], $params, $options);
    }

    /**
     * A point on the map, with an optional `name` and `address`. WhatsApp only.
     *
     * @param  array{to: string, latitude: float, longitude: float, name?: string, address?: string, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function sendLocation(array $params, array $options = []): array
    {
        return $this->sendContent('location', ['latitude', 'longitude', 'name', 'address'], $params, $options);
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
            'filename' => $type === 'document' ? ($params['filename'] ?? null) : null,
            'caption' => $caption ? ($params['caption'] ?? null) : null,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->send([
            'to' => $params['to'],
            'channel' => $params['channel'] ?? 'auto',
            'type' => $type,
            $type => $part,
        ], $options);
    }

    /**
     * @param  list<string>  $keys  The keys of the type's object, in the API's order.
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function sendContent(string $type, array $keys, array $params, array $options): array
    {
        $part = array_filter(array_intersect_key($params, array_flip($keys)), static fn (mixed $value): bool => $value !== null);

        return $this->send([
            'to' => $params['to'],
            'channel' => $params['channel'] ?? 'auto',
            'type' => $type,
            $type => array_merge(array_intersect_key(array_flip($keys), $part), $part),
        ], $options);
    }
}
