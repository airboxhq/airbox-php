<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Contacts: record that a customer agreed to be written to, or took it back.
 */
final class Contacts
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Records the contact's consent to be written to.
     *
     * @return array<string, mixed>
     */
    public function grantConsent(string $phone): array
    {
        return $this->client->request('POST', '/contacts/'.rawurlencode($phone).'/consent');
    }

    /**
     * Records that the contact withdrew consent.
     *
     * @return array<string, mixed>
     */
    public function withdrawConsent(string $phone): array
    {
        return $this->client->request('DELETE', '/contacts/'.rawurlencode($phone).'/consent');
    }
}
