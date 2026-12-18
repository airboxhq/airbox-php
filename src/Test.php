<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Test: write to your workspace as a customer. Only a test key may call it.
 */
final class Test
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * An inbound message from a customer. The API answers `test_key_required` to a live key.
     *
     * `from` is the customer's number, or a WhatsApp `user_id` to make up a customer with no number.
     *
     * With `type` `button_reply` or `list_reply` it answers the last buttons or list the test key sent that number.
     *
     * @param  array{from: string, text?: array{body: string}, name?: string, type?: string, caption?: string, location?: array{latitude: float, longitude: float, name?: string, address?: string}, button_reply?: array{id: string, title: string}, list_reply?: array{id: string, title: string, description?: string}}  $params
     * @return array<string, mixed>
     */
    public function inbound(array $params): array
    {
        return $this->client->request('POST', '/test/inbound', Keys::toApi($params));
    }
}
