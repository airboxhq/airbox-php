<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Templates: the approved ones, and sending one.
 */
final class Templates
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * The approved templates, as the array inside the API's `data`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        $answer = $this->client->request('GET', '/templates');

        return array_values($answer['data'] ?? []);
    }

    /**
     * Sends a template. `parameters` is a list of strings or a map of strings, sent as given.
     * Templates go out on WhatsApp.
     *
     * @param  array{to: string, language: string, parameters?: list<string>|array<string, string>, channel?: string}  $params
     * @param  array{idempotency_key?: string}  $options
     * @return array<string, mixed>
     */
    public function send(string $name, array $params, array $options = []): array
    {
        $template = ['name' => $name, 'language' => $params['language']];

        if (isset($params['parameters'])) {
            $template['parameters'] = $params['parameters'];
        }

        return $this->client->request('POST', '/messages', [
            'to' => $params['to'],
            'channel' => $params['channel'] ?? 'whatsapp',
            'type' => 'template',
            'template' => $template,
        ], Keys::idempotency($options));
    }
}
