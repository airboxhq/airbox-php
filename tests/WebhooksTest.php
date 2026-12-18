<?php

declare(strict_types=1);

namespace Airbox\Tests;

use Airbox\Client;
use Airbox\Events\ChannelUpdated;
use Airbox\Events\MessageEdited;
use Airbox\Events\MessageReaction;
use Airbox\Events\MessageReceived;
use Airbox\Events\MessageRefused;
use Airbox\Events\MessageStatus;
use Airbox\Events\WebhookTest;
use Airbox\Webhook;
use Airbox\WebhookEvent;
use Airbox\WebhookVerificationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhooksTest extends TestCase
{
    private const SECRET = 'whsec_YWlyYm94LXNkay10ZXN0LXNlY3JldC0zMi1ieXRlcyE=';

    private const VECTOR_BODY = '{"type":"webhook.test","timestamp":"2026-10-09T09:30:00+00:00","workspace":{"id":"0199c5e2-0d4b-7e21-a3f6-8c2b1e7d9a40","name":"Smile Clinic"},"data":{"message":"Checking the webhook address. If this event arrived, everything is set up."}}';

    private const VECTOR_SIGNATURE = 'v1,6olGQmjZo1MmlZQTg8z4rjCca/jJazwp8JlQuAUA1ww=';

    private const WORKSPACE = ['id' => 'ws_1', 'name' => 'Smile Clinic'];

    protected function tearDown(): void
    {
        putenv('AIRBOX_WEBHOOK_SECRET');
    }

    private static function sign(string $id, int $timestamp, string $body, string $secret = self::SECRET): string
    {
        $key = base64_decode(str_replace('whsec_', '', $secret), true);

        return 'v1,'.base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$body, $key, true));
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{0: string, 1: array<string, string>}
     */
    private static function signed(array $event, ?int $timestamp = null, string $secret = self::SECRET): array
    {
        $timestamp ??= time();
        $body = json_encode($event, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return [$body, [
            'webhook-id' => 'msg_1',
            'webhook-timestamp' => (string) $timestamp,
            'webhook-signature' => self::sign('msg_1', $timestamp, $body, $secret),
        ]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function event(string $type, array $data): array
    {
        return ['type' => $type, 'mode' => 'live', 'timestamp' => '2026-10-09T09:30:00+00:00', 'workspace' => self::WORKSPACE, 'data' => $data];
    }

    /**
     * @param  array<string, string|list<string>>  $headers
     */
    private function assertRefused(string $body, array $headers, string $secret = self::SECRET, int $tolerance = 300): void
    {
        try {
            Webhook::verify($body, $headers, $secret, $tolerance);
        } catch (WebhookVerificationException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The webhook should have been refused.');
    }

    public function test_the_fixed_vector_from_crm_ai_verifies(): void
    {
        $headers = ['webhook-id' => 'msg_test_1', 'webhook-timestamp' => '1760002200', 'webhook-signature' => self::VECTOR_SIGNATURE];
        $event = Webhook::verify(self::VECTOR_BODY, $headers, self::SECRET, 1_000_000_000);

        $this->assertInstanceOf(WebhookTest::class, $event);
        $this->assertSame('webhook.test', $event->type);
        $this->assertSame('msg_test_1', $event->id);
        $this->assertNull($event->mode);
        $this->assertSame('Checking the webhook address. If this event arrived, everything is set up.', $event->data['message']);
        $this->assertSame(['id' => '0199c5e2-0d4b-7e21-a3f6-8c2b1e7d9a40', 'name' => 'Smile Clinic'], $event->workspace);
        $this->assertRefused(self::VECTOR_BODY, $headers);
    }

    /**
     * @return array<string, array{0: string, 1: class-string<WebhookEvent>, 2: array<string, mixed>}>
     */
    public static function typedEvents(): array
    {
        return [
            'received' => ['message.received', MessageReceived::class, ['id' => 'm1', 'from' => '+7701', 'text' => ['body' => 'Hi']]],
            'reaction' => ['message.reaction', MessageReaction::class, ['message_id' => 'm1', 'contact_id' => 'c1', 'from' => '+7701', 'user_id' => null, 'username' => null, 'channel' => 'whatsapp', 'emoji' => 'x', 'action' => 'added', 'reacted_at' => 't']],
            'edited' => ['message.edited', MessageEdited::class, ['id' => 'm1', 'contact_id' => 'c1', 'from' => '+7701', 'user_id' => null, 'username' => null, 'channel' => 'instagram', 'text' => 'New', 'edit_count' => 1, 'edited_at' => 't']],
            'status' => ['message.status', MessageStatus::class, ['id' => 'm2', 'status' => 'delivered', 'channel' => 'whatsapp']],
            'refused' => ['message.refused', MessageRefused::class, ['id' => 'm3', 'status' => 'refused', 'channel' => 'whatsapp']],
            'channel' => ['channel.updated', ChannelUpdated::class, ['channel' => 'whatsapp', 'status' => 'connected']],
            'test' => ['webhook.test', WebhookTest::class, ['message' => 'Hello']],
        ];
    }

    /**
     * @param  class-string<WebhookEvent>  $class
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('typedEvents')]
    public function test_each_typed_event_parses_to_its_type(string $type, string $class, array $data): void
    {
        [$body, $headers] = self::signed(self::event($type, $data));
        $event = Webhook::verify($body, $headers, self::SECRET);

        $this->assertInstanceOf($class, $event);
        $this->assertSame($type, $event->type);
        $this->assertSame($headers['webhook-id'], $event->id);
        $this->assertSame('live', $event->mode);
        $this->assertSame($data, $event->data);
        $this->assertSame(self::WORKSPACE, $event->workspace);
        $this->assertSame('2026-10-09T09:30:00+00:00', $event->timestamp);
    }

    public function test_a_story_reply_and_an_edited_message_keep_reply_to_and_edited_at_as_sent(): void
    {
        $data = ['id' => 'm1', 'reply_to' => ['type' => 'story', 'id' => 's1', 'url' => null], 'edited_at' => '2026-10-09T09:31:00+00:00'];
        [$body, $headers] = self::signed(self::event('message.received', $data));
        $event = Webhook::verify($body, $headers, self::SECRET);

        $this->assertSame(['type' => 'story', 'id' => 's1', 'url' => null], $event->data['reply_to']);
        $this->assertSame('2026-10-09T09:31:00+00:00', $event->data['edited_at']);
    }

    public function test_an_unknown_type_gives_the_generic_event(): void
    {
        [$body, $headers] = self::signed(self::event('invoice.paid', ['amount' => 5]));
        $event = Webhook::verify($body, $headers, self::SECRET);

        $this->assertSame(WebhookEvent::class, $event::class);
        $this->assertSame('invoice.paid', $event->type);
        $this->assertSame(['amount' => 5], $event->data);
    }

    public function test_a_changed_body_a_wrong_secret_and_a_wrong_signature_are_refused(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));

        $this->assertRefused(str_replace('Hi', 'Ho', $body), $headers);
        $this->assertRefused($body, $headers, 'whsec_'.base64_encode('another-secret-another-secret-1234'));
        $this->assertRefused($body, ['webhook-signature' => 'v1,AAAA'] + $headers);
        $this->assertRefused($body, ['webhook-signature' => 'v1'] + $headers);
        $this->assertRefused($body, ['webhook-id' => 'msg_2'] + $headers);
    }

    public function test_a_timestamp_301_seconds_old_or_ahead_is_refused(): void
    {
        foreach ([-301, 301] as $offset) {
            [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']), time() + $offset);
            $this->assertRefused($body, $headers);
        }

        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']), time() - 299);
        $this->assertSame('webhook.test', Webhook::verify($body, $headers, self::SECRET)->type);

        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']), time() - 600);
        $this->assertSame('webhook.test', Webhook::verify($body, $headers, self::SECRET, 900)->type);
    }

    public function test_missing_or_malformed_headers_are_refused(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));

        foreach (array_keys($headers) as $name) {
            $this->assertRefused($body, array_diff_key($headers, [$name => true]));
            $this->assertRefused($body, [$name => ''] + $headers);
        }

        $this->assertRefused($body, []);
        $this->assertRefused($body, ['webhook-timestamp' => time().'x'] + $headers);
        $this->assertRefused($body, ['webhook-timestamp' => '-5'] + $headers);
    }

    public function test_only_v2_signatures_are_refused_and_v1_among_bad_ones_passes(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));
        $right = $headers['webhook-signature'];

        $this->assertRefused($body, ['webhook-signature' => str_replace('v1,', 'v2,', $right)] + $headers);
        $this->assertRefused($body, ['webhook-signature' => 'v2,'.substr($right, 3).' v3,abc'] + $headers);

        foreach (['v1,wrong '.$right, 'v2,'.substr($right, 3).' '.$right, $right.' v1,wrong'] as $signature) {
            $this->assertSame('webhook.test', Webhook::verify($body, ['webhook-signature' => $signature] + $headers, self::SECRET)->type);
        }
    }

    public function test_header_names_in_any_case_and_lists_pass(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));
        $shouting = [
            'Webhook-Id' => [$headers['webhook-id']],
            'WEBHOOK-TIMESTAMP' => $headers['webhook-timestamp'],
            'Webhook-Signature' => [$headers['webhook-signature']],
        ];

        $this->assertSame('webhook.test', Webhook::verify($body, $shouting, self::SECRET)->type);
    }

    public function test_the_body_is_checked_as_bytes(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Привет']));

        $this->assertSame('Привет', Webhook::verify($body, $headers, self::SECRET)->data['message']);
        $this->assertRefused(json_encode(json_decode($body, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), $headers);
    }

    public function test_a_secret_without_whsec_passes(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));

        $this->assertSame('webhook.test', Webhook::verify($body, $headers, substr(self::SECRET, 6))->type);
    }

    public function test_the_secret_falls_back_to_the_environment(): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('AIRBOX_WEBHOOK_SECRET');
        try {
            Webhook::verify($body, $headers);
        } finally {
            putenv('AIRBOX_WEBHOOK_SECRET='.self::SECRET);
            $this->assertSame('webhook.test', Webhook::verify($body, $headers)->type);
            putenv('AIRBOX_WEBHOOK_SECRET');
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badSecrets(): array
    {
        return ['empty' => [''], 'prefix only' => ['whsec_'], 'not base64' => ['whsec_not base64!']];
    }

    #[DataProvider('badSecrets')]
    public function test_a_missing_empty_or_invalid_secret_is_a_configuration_error_not_a_refusal(string $secret): void
    {
        [$body, $headers] = self::signed(self::event('webhook.test', ['message' => 'Hi']));

        try {
            Webhook::verify($body, $headers, $secret);
            $this->fail('A configuration error was expected.');
        } catch (WebhookVerificationException) {
            $this->fail('A bad secret is not a bad signature.');
        } catch (\InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_a_body_that_is_not_json_is_refused_after_the_signature_checks_out(): void
    {
        $now = time();
        $headers = ['webhook-id' => 'msg_1', 'webhook-timestamp' => (string) $now, 'webhook-signature' => self::sign('msg_1', $now, 'not json')];

        $this->assertRefused('not json', $headers);
    }

    public function test_the_client_has_webhooks_verify(): void
    {
        [$body, $headers] = self::signed(self::event('message.status', ['id' => 'm1', 'status' => 'read']));
        $client = new Client('key_test');

        $this->assertInstanceOf(MessageStatus::class, $client->webhooks->verify($body, $headers, self::SECRET));
    }
}
