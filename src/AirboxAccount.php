<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The Airbox API with an account key (`abx_acct_`): read the account, list and create its workspaces and make their
 * connect links. Use `Client` for a workspace key.
 *
 * @phpstan-import-type GoLiveStep from Workspace
 * @phpstan-type AccountAnswer array{id: string, name: string, created_at: string, workspaces: int, webhook: array{url: string|null, events: list<string>}}
 */
final class AirboxAccount
{
    public const VERSION = Client::VERSION;

    public readonly AccountWorkspaces $workspaces;

    public readonly AccountConnectLink $connectLink;

    private readonly Client $client;

    /**
     * @param  string  $apiKey  An account key, `abx_acct_`.
     * @param  string|null  $baseUrl  Defaults to `AIRBOX_BASE_URL` from the environment, then to the production API.
     */
    public function __construct(string $apiKey, ?string $baseUrl = null)
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('An account key is required.');
        }

        if (str_starts_with($apiKey, 'abx_live_') || str_starts_with($apiKey, 'abx_test_')) {
            throw new \InvalidArgumentException('This is a workspace key (abx_live_ or abx_test_). Use Airbox\Client for a workspace key, and AirboxAccount for an account key.');
        }

        $this->client = new Client($apiKey, $baseUrl, true);
        $this->workspaces = new AccountWorkspaces($this->client);
        $this->connectLink = new AccountConnectLink($this->client);
    }

    /**
     * The account: its id, name, workspace count and webhook.
     *
     * @return AccountAnswer
     */
    public function get(): array
    {
        return $this->client->request('GET', '/account');
    }
}
