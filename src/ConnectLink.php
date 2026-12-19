<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The workspace's connect link: one page where a client connects its WhatsApp number and Instagram account. Needs a live key.
 *
 * @phpstan-type ConnectLinkPhone array{display_name?: string|null, category?: 'APPAREL'|'AUTO'|'BEAUTY'|'EDU'|'ENTERTAIN'|'EVENT_PLAN'|'FINANCE'|'GOVT'|'GROCERY'|'HEALTH'|'HOTEL'|'NONPROFIT'|'OTHER'|'PROF_SERVICES'|'RESTAURANT'|'RETAIL'|'TRAVEL', description?: string|null}
 * @phpstan-type ConnectLinkBusiness array{id?: string, name?: string|null, email?: string|null, website?: string|null, country?: 'KZ'|'RU'|'UZ'|'KG'|'TJ'|'TM'|'AZ'|'AM'|'GE'|'BY'|'UA'|'MD'|'TR'|'AE'|'DE'|'GB'|'US'|'auto', phone?: string|null}
 * @phpstan-type ConnectLinkParams array{language?: 'ru'|'en', phone?: ConnectLinkPhone, business?: ConnectLinkBusiness}
 * @phpstan-type ConnectLinkAnswer array{url: string, expires_at: string, connected_channels: list<'whatsapp'|'instagram'>, created_at: string}
 */
final class ConnectLink
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Makes the link and replaces the open one. It works for 7 days, once for each channel, and `channel.updated` says
     * when a channel connects. A test key gets the `live_key_required` error.
     *
     * @param  ConnectLinkParams  $params  The body of `POST /v1/connect_link` as the API names it.
     * @param  array{idempotency_key?: string}  $options  The same key with the same body within 24 hours returns the first link.
     * @return ConnectLinkAnswer
     */
    public function create(array $params = [], array $options = []): array
    {
        return $this->client->request('POST', '/connect_link', $params, Keys::idempotency($options));
    }

    /**
     * The open link.
     *
     * @return ConnectLinkAnswer
     */
    public function get(): array
    {
        return $this->client->request('GET', '/connect_link');
    }

    /**
     * Closes the open link. Answers with nothing.
     */
    public function revoke(): void
    {
        $this->client->request('DELETE', '/connect_link');
    }
}
