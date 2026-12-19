<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The account's workspaces.
 *
 * @phpstan-import-type GoLiveStep from Workspace
 * @phpstan-type WorkspaceState array{id: string, name: string, live: bool, to_go_live: list<GoLiveStep>}
 * @phpstan-type NewWorkspaceKey array{id: string, name: string, mode: 'live'|'test', key: string, created_at: string}
 */
final class AccountWorkspaces
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Every workspace of the account, as the array inside the API's `data`.
     *
     * @return list<WorkspaceState>
     */
    public function list(): array
    {
        $answer = $this->client->request('GET', '/account/workspaces');

        return array_values($answer['data'] ?? []);
    }

    /**
     * A workspace with its channels.
     *
     * @return array{id: string, name: string, live: bool, to_go_live: list<GoLiveStep>, channels: list<array<string, mixed>>}
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/account/workspaces/'.rawurlencode($id));
    }

    /**
     * Makes a workspace. The answer carries `keys`, a live and a test key, and it carries them once: the keys are
     * absent from an idempotent replay, so save them from the first answer.
     *
     * @param  array{idempotency_key?: string}  $options  The same key never makes two workspaces.
     * @return array{id: string, name: string, live: bool, to_go_live: list<GoLiveStep>, keys?: array{live: NewWorkspaceKey, test: NewWorkspaceKey}|null}
     */
    public function create(string $name, array $options = []): array
    {
        return $this->client->request('POST', '/account/workspaces', ['name' => $name], Keys::idempotency($options));
    }
}
