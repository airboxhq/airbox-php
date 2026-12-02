<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Channels: your connected channels with their status, limits and rules.
 */
final class Channels
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Your channels, as the array inside the API's `data`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        $answer = $this->client->request('GET', '/channels');

        return array_values($answer['data'] ?? []);
    }
}
