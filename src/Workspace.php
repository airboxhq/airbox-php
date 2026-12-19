<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The workspace this key belongs to, and what is left to go live.
 *
 * @phpstan-type GoLiveStep array{step: 'claim'|'webhook'|'live_key'|'channel'|'first_message'|'payment', by: 'agent'|'person', done: bool, title: string, description: string, page?: string, url?: string|null, endpoint?: string|null}
 * @phpstan-type CurrentWorkspace array{workspace: array{id: string, name: string}, claim_by: string|null, live: bool, to_go_live: list<GoLiveStep>}
 */
final class Workspace
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * The workspace's id and name, who claims it, whether it is live, and the steps to go live.
     *
     * @return CurrentWorkspace
     */
    public function get(): array
    {
        return $this->client->request('GET', '/workspace');
    }
}
