<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Contacts: look customers up, read a conversation, and record that a customer agreed to be written to or took it back.
 * A contact's `phone` is `null` for a customer known only by a WhatsApp `user_id` or an Instagram address.
 */
final class Contacts
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * A page of contacts. Filter by `phone`, page with `limit` (1 to 100) and `after`, the `id` of the last contact
     * on the previous page. Params you leave out are not sent.
     *
     * @param  array{phone?: string, limit?: int, after?: string}  $params
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/contacts'.self::query($params, ['phone', 'limit', 'after']));
    }

    /**
     * A contact by its id.
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/contacts/'.rawurlencode($id));
    }

    /**
     * A page of the contact's conversation, newest first. Each message has a `direction`, `inbound` or `outbound`.
     * Page with `limit` (1 to 100) and `after`, the `id` of the last message on the previous page.
     *
     * @param  array{limit?: int, after?: string}  $params
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     */
    public function listMessages(string $id, array $params = []): array
    {
        return $this->client->request('GET', '/contacts/'.rawurlencode($id).'/messages'.self::query($params, ['limit', 'after']));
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

    /**
     * The query string for the keys given, empty when none is. Values are encoded, a `+` goes as `%2B`.
     *
     * @param  array<string, mixed>  $params
     * @param  list<string>  $keys
     */
    private static function query(array $params, array $keys): string
    {
        $given = array_filter(
            array_intersect_key($params, array_flip($keys)),
            static fn (mixed $value): bool => $value !== null,
        );

        return $given === [] ? '' : '?'.http_build_query($given, '', '&', PHP_QUERY_RFC3986);
    }
}
