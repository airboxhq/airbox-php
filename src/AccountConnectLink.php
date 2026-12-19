<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The connect link of one of the account's workspaces. The params and the answer are the ones of `ConnectLink`.
 *
 * @phpstan-import-type ConnectLinkParams from ConnectLink
 * @phpstan-import-type ConnectLinkAnswer from ConnectLink
 */
final class AccountConnectLink
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Makes the workspace's link and replaces the open one.
     *
     * @param  ConnectLinkParams  $params
     * @param  array{idempotency_key?: string}  $options  The same key with the same body within 24 hours returns the first link.
     * @return ConnectLinkAnswer
     */
    public function create(string $workspaceId, array $params = [], array $options = []): array
    {
        return $this->client->request('POST', self::path($workspaceId), $params, Keys::idempotency($options));
    }

    /**
     * The workspace's open link.
     *
     * @return ConnectLinkAnswer
     */
    public function get(string $workspaceId): array
    {
        return $this->client->request('GET', self::path($workspaceId));
    }

    /**
     * Closes the workspace's open link. Answers with nothing.
     */
    public function revoke(string $workspaceId): void
    {
        $this->client->request('DELETE', self::path($workspaceId));
    }

    private static function path(string $workspaceId): string
    {
        return '/account/workspaces/'.rawurlencode($workspaceId).'/connect_link';
    }
}
