<?php

declare(strict_types=1);

namespace Airbox\Tests;

use Airbox\AirboxAccount;
use Airbox\AirboxException;
use Airbox\Client;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private static mixed $server = null;

    private static string $log;

    private static int $port;

    private Client $client;

    public static function setUpBeforeClass(): void
    {
        self::$log = sys_get_temp_dir().'/airbox-php-test-'.getmypid().'.log';

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:'.self::$port, __DIR__.'/server.php'],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            ['AIRBOX_TEST_LOG' => self::$log],
        );

        for ($i = 0; $i < 100; $i++) {
            $connection = @fsockopen('127.0.0.1', self::$port);

            if ($connection !== false) {
                fclose($connection);

                return;
            }

            usleep(50_000);
        }

        self::fail('The test server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }

        @unlink(self::$log);
    }

    protected function setUp(): void
    {
        @unlink(self::$log);
        $this->client = new Client('key_test', 'http://127.0.0.1:'.self::$port.'/api/v1');
    }

    /**
     * @return array<string, mixed>
     */
    private function last(): array
    {
        $lines = array_filter(explode("\n", (string) file_get_contents(self::$log)));

        return json_decode((string) end($lines), true);
    }

    public function test_version_and_user_agent(): void
    {
        $this->assertSame('0.10.0', Client::VERSION);

        $this->client->channels->list();

        $this->assertSame('airbox-php/0.10.0', $this->last()['headers']['user-agent']);
        $this->assertSame('Bearer key_test', $this->last()['headers']['authorization']);
    }

    public function test_send_sends_the_body_as_given_and_the_idempotency_key(): void
    {
        $message = $this->client->messages->send(
            ['to' => '+77011234567', 'channel' => 'whatsapp', 'type' => 'template', 'template' => ['name' => 'order_ready', 'language' => 'ru', 'parameters' => ['orderNo' => '1042']]],
            ['idempotency_key' => 'order-1'],
        );

        $request = $this->last();
        $this->assertSame('msg_1', $message['id']);
        $this->assertSame('POST', $request['method']);
        $this->assertSame('/api/v1/messages', $request['path']);
        $this->assertSame('order-1', $request['headers']['idempotency-key']);
        $this->assertSame('application/json', $request['headers']['content-type']);
        $this->assertSame(['orderNo' => '1042'], json_decode($request['body'], true)['template']['parameters']);
    }

    public function test_get(): void
    {
        $message = $this->client->messages->get('msg_1');

        $this->assertSame('delivered', $message['status']);
        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/messages/msg_1', $this->last()['path']);
        $this->assertArrayNotHasKey('idempotency-key', $this->last()['headers']);
    }

    public function test_send_text_defaults_to_auto(): void
    {
        $this->client->messages->sendText(['to' => '+77011234567', 'body' => 'Hi'], ['idempotencyKey' => 'k1']);

        $this->assertSame(
            ['to' => '+77011234567', 'channel' => 'auto', 'type' => 'text', 'text' => ['body' => 'Hi']],
            json_decode($this->last()['body'], true),
        );
        $this->assertSame('k1', $this->last()['headers']['idempotency-key']);
    }

    public function test_send_text_takes_a_whatsapp_user_id_as_it_is(): void
    {
        $this->client->messages->sendText(['to' => 'KZ.13491208655302741918', 'body' => 'Hi']);

        $this->assertSame(
            ['to' => 'KZ.13491208655302741918', 'channel' => 'auto', 'type' => 'text', 'text' => ['body' => 'Hi']],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_send_image_by_url_with_caption(): void
    {
        $this->client->messages->sendImage(['to' => '+7701', 'url' => 'https://x.test/a.jpg', 'caption' => 'Look', 'channel' => 'whatsapp']);

        $this->assertSame(
            ['to' => '+7701', 'channel' => 'whatsapp', 'type' => 'image', 'image' => ['url' => 'https://x.test/a.jpg', 'caption' => 'Look']],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_send_video_by_media_id_leaves_out_missing_keys(): void
    {
        $this->client->messages->sendVideo(['to' => '+7701', 'mediaId' => 'med_1']);

        $this->assertSame(
            ['to' => '+7701', 'channel' => 'auto', 'type' => 'video', 'video' => ['media_id' => 'med_1']],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_send_audio_and_voice_take_no_caption(): void
    {
        $this->client->messages->sendAudio(['to' => '+7701', 'media_id' => 'med_1', 'caption' => 'ignored']);
        $this->assertSame(['media_id' => 'med_1'], json_decode($this->last()['body'], true)['audio']);

        $this->client->messages->sendVoice(['to' => '+7701', 'url' => 'https://x.test/v.ogg']);
        $body = json_decode($this->last()['body'], true);
        $this->assertSame('voice', $body['type']);
        $this->assertSame(['url' => 'https://x.test/v.ogg'], $body['voice']);
    }

    public function test_send_document_keeps_its_filename_and_caption(): void
    {
        $this->client->messages->sendDocument(['to' => '+7701', 'url' => 'https://x.test/1042.pdf', 'filename' => 'invoice-1042.pdf', 'caption' => 'Invoice']);

        $this->assertSame(
            ['to' => '+7701', 'channel' => 'auto', 'type' => 'document', 'document' => ['url' => 'https://x.test/1042.pdf', 'filename' => 'invoice-1042.pdf', 'caption' => 'Invoice']],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_send_buttons_list_and_location_in_the_apis_order_without_nulls(): void
    {
        $buttons = [['id' => 'pickup-today', 'title' => 'Today'], ['id' => 'pickup-tomorrow', 'title' => 'Tomorrow']];
        $this->client->messages->sendButtons(['to' => '+7701', 'options' => $buttons, 'body' => 'When?', 'header' => null], ['idempotency_key' => 'k2']);
        $this->assertSame(['body' => 'When?', 'options' => $buttons], json_decode($this->last()['body'], true)['buttons']);
        $this->assertSame('k2', $this->last()['headers']['idempotency-key']);

        $sections = [['title' => 'Today', 'rows' => [['id' => 'today-18', 'title' => '18:00 to 20:00']]]];
        $this->client->messages->sendList(['to' => '+7701', 'body' => 'When?', 'button' => 'Pick', 'sections' => $sections, 'channel' => 'whatsapp']);
        $this->assertSame(
            ['to' => '+7701', 'channel' => 'whatsapp', 'type' => 'list', 'list' => ['body' => 'When?', 'button' => 'Pick', 'sections' => $sections]],
            json_decode($this->last()['body'], true),
        );

        $this->client->messages->sendLocation(['to' => '+7701', 'latitude' => 43.238949, 'longitude' => 76.889709, 'name' => 'Pickup point']);
        $this->assertSame(['latitude' => 43.238949, 'longitude' => 76.889709, 'name' => 'Pickup point'], json_decode($this->last()['body'], true)['location']);
    }

    public function test_templates_list_returns_the_data_array(): void
    {
        $templates = $this->client->templates->list();

        $this->assertSame([['name' => 'order_ready', 'language' => 'ru']], $templates);
        $this->assertSame('/api/v1/templates', $this->last()['path']);
    }

    public function test_templates_send_keeps_parameters_as_given(): void
    {
        $this->client->templates->send(
            'order_ready',
            ['to' => '+7701', 'language' => 'ru', 'parameters' => ['orderNo' => '1042']],
            ['idempotency_key' => 't1'],
        );

        $this->assertSame(
            [
                'to' => '+7701',
                'channel' => 'whatsapp',
                'type' => 'template',
                'template' => ['name' => 'order_ready', 'language' => 'ru', 'parameters' => ['orderNo' => '1042']],
            ],
            json_decode($this->last()['body'], true),
        );
        $this->assertSame('t1', $this->last()['headers']['idempotency-key']);
    }

    public function test_templates_send_without_parameters(): void
    {
        $this->client->templates->send('hello', ['to' => '+7701', 'language' => 'en']);

        $this->assertSame(['name' => 'hello', 'language' => 'en'], json_decode($this->last()['body'], true)['template']);
    }

    public function test_media_upload_a_path(): void
    {
        $path = sys_get_temp_dir().'/airbox-photo-'.getmypid().'.png';
        file_put_contents($path, "\x89PNG\r\n\x1a\nbytes");

        try {
            $media = $this->client->media->upload($path);
        } finally {
            unlink($path);
        }

        $request = $this->last();
        $this->assertSame('med_1', $media['id']);
        $this->assertSame('POST', $request['method']);
        $this->assertSame('/api/v1/media', $request['path']);
        $this->assertStringStartsWith('multipart/form-data; boundary=', $request['headers']['content-type']);
        $this->assertSame('whatsapp', $request['post']['channel']);
        $this->assertSame(basename($path), $request['files']['file']['name']);
        $this->assertSame('image/png', $request['files']['file']['type']);
        $this->assertSame("\x89PNG\r\n\x1a\nbytes", base64_decode($request['files']['file']['content']));
    }

    public function test_media_upload_bytes_with_options(): void
    {
        $this->client->media->upload("OggS\x00bytes", ['channel' => 'whatsapp', 'filename' => 'note.ogg', 'content_type' => 'audio/ogg']);

        $file = $this->last()['files']['file'];
        $this->assertSame('note.ogg', $file['name']);
        $this->assertSame('audio/ogg', $file['type']);
        $this->assertSame("OggS\x00bytes", base64_decode($file['content']));
    }

    public function test_media_upload_bytes_default_name_and_type(): void
    {
        $this->client->media->upload('plain bytes');

        $file = $this->last()['files']['file'];
        $this->assertSame('file', $file['name']);
        $this->assertSame('application/octet-stream', $file['type']);
    }

    public function test_media_download_returns_the_bytes(): void
    {
        $bytes = $this->client->media->download('med_1');

        $this->assertSame("\x00\x01\xff binary \x89PNG", $bytes);
        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/media/med_1', $this->last()['path']);
        $this->assertSame('*/*', $this->last()['headers']['accept']);
    }

    public function test_media_download_error_is_decoded(): void
    {
        try {
            $this->client->media->download('gone');
            $this->fail('Expected an exception.');
        } catch (AirboxException $e) {
            $this->assertSame('media_expired', $e->errorCode);
            $this->assertSame(404, $e->status);
            $this->assertSame('req_gone', $e->requestId);
        }
    }

    public function test_contacts_encode_the_phone(): void
    {
        $granted = $this->client->contacts->grantConsent('+77011234567');

        $this->assertTrue($granted['granted']);
        $this->assertSame('POST', $this->last()['method']);
        $this->assertSame('/api/v1/contacts/%2B77011234567/consent', $this->last()['path']);
        $this->assertSame('', $this->last()['body']);
        $this->assertArrayNotHasKey('content-type', $this->last()['headers']);

        $withdrawn = $this->client->contacts->withdrawConsent('+77011234567');

        $this->assertFalse($withdrawn['granted']);
        $this->assertSame('DELETE', $this->last()['method']);
        $this->assertSame('/api/v1/contacts/%2B77011234567/consent', $this->last()['path']);
    }

    public function test_contacts_list_sends_only_the_params_given_and_encodes_the_phone(): void
    {
        $page = $this->client->contacts->list(['phone' => '+77011234567', 'limit' => 50, 'after' => 'c0']);

        $this->assertSame('c1', $page['data'][0]['id']);
        $this->assertFalse($page['has_more']);
        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/contacts', $this->last()['path']);
        $this->assertSame('phone=%2B77011234567&limit=50&after=c0', $this->last()['query']);
        $this->assertSame('', $this->last()['body']);
        $this->assertArrayNotHasKey('content-type', $this->last()['headers']);

        $this->client->contacts->list();
        $this->assertSame('', $this->last()['query']);

        $this->client->contacts->list(['limit' => 5, 'phone' => null]);
        $this->assertSame('limit=5', $this->last()['query']);
    }

    public function test_contacts_get_returns_the_contact(): void
    {
        $contact = $this->client->contacts->get('c1');

        $this->assertSame('Asel', $contact['name']);
        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/contacts/c1', $this->last()['path']);
    }

    public function test_contacts_list_messages_pages_with_a_direction_on_each_message(): void
    {
        $page = $this->client->contacts->listMessages('c1', ['limit' => 50, 'after' => 'm0']);

        $this->assertSame(['outbound', 'inbound'], array_column($page['data'], 'direction'));
        $this->assertTrue($page['has_more']);
        $this->assertSame('/api/v1/contacts/c1/messages', $this->last()['path']);
        $this->assertSame('limit=50&after=m0', $this->last()['query']);

        $this->client->contacts->listMessages('c1');
        $this->assertSame('', $this->last()['query']);
    }

    public function test_contacts_get_error_is_an_exception(): void
    {
        try {
            $this->client->contacts->get('missing');
            $this->fail('Expected an exception.');
        } catch (AirboxException $e) {
            $this->assertSame('not_found', $e->errorCode);
            $this->assertSame(404, $e->status);
            $this->assertSame('req_nf', $e->requestId);
        }
    }

    public function test_channels_list_returns_the_data_array(): void
    {
        $this->assertSame([['channel' => 'whatsapp', 'status' => 'connected']], $this->client->channels->list());
        $this->assertSame('/api/v1/channels', $this->last()['path']);
    }

    public function test_test_inbound(): void
    {
        $answer = $this->client->test->inbound(['from' => '+77011234567', 'text' => ['body' => 'Hello'], 'name' => 'Asel']);

        $this->assertSame('in_1', $answer['id']);
        $this->assertSame('POST', $this->last()['method']);
        $this->assertSame('/api/v1/test/inbound', $this->last()['path']);
        $this->assertSame(
            ['from' => '+77011234567', 'text' => ['body' => 'Hello'], 'name' => 'Asel'],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_test_inbound_takes_a_user_id_in_from(): void
    {
        $this->client->test->inbound(['from' => 'KZ.ENT.13491208655302741918', 'text' => ['body' => 'Hello']]);

        $this->assertSame(
            ['from' => 'KZ.ENT.13491208655302741918', 'text' => ['body' => 'Hello']],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_test_inbound_writes_a_reaction_an_edit_and_a_story_reply(): void
    {
        $this->client->test->inbound(['from' => '+7701', 'type' => 'reaction', 'reaction' => ['messageId' => 'm1', 'emoji' => 'x', 'action' => 'added']]);
        $this->assertSame(
            ['from' => '+7701', 'type' => 'reaction', 'reaction' => ['message_id' => 'm1', 'emoji' => 'x', 'action' => 'added']],
            json_decode($this->last()['body'], true),
        );

        $this->client->test->inbound(['from' => '+7701', 'type' => 'edit', 'edit' => ['message_id' => 'm1', 'text' => 'New']]);
        $this->assertSame(
            ['from' => '+7701', 'type' => 'edit', 'edit' => ['message_id' => 'm1', 'text' => 'New']],
            json_decode($this->last()['body'], true),
        );

        $this->client->test->inbound(['from' => '+7701', 'text' => ['body' => 'Hi'], 'reply_to' => ['type' => 'story', 'id' => 's1']]);
        $this->assertSame(
            ['from' => '+7701', 'text' => ['body' => 'Hi'], 'reply_to' => ['type' => 'story', 'id' => 's1']],
            json_decode($this->last()['body'], true),
        );
    }

    public function test_an_error_answer_becomes_an_exception(): void
    {
        try {
            $this->client->messages->get('missing');
            $this->fail('Expected an exception.');
        } catch (AirboxException $e) {
            $this->assertSame('not_found', $e->errorCode);
            $this->assertSame('No such message.', $e->getMessage());
            $this->assertSame(404, $e->status);
            $this->assertSame('req_err', $e->requestId);
        }
    }

    public function test_an_empty_key_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client('');
    }

    public function test_connect_link_create_sends_the_body_as_given_and_the_idempotency_key(): void
    {
        $params = ['language' => 'en', 'phone' => ['display_name' => 'Takhet', 'category' => 'RETAIL', 'description' => 'Shop'], 'business' => ['id' => '123', 'country' => 'KZ']];
        $link = $this->client->connectLink->create($params, ['idempotency_key' => 'client-1042']);

        $this->assertSame('POST', $this->last()['method']);
        $this->assertSame('/api/v1/connect_link', $this->last()['path']);
        $this->assertSame($params, json_decode($this->last()['body'], true));
        $this->assertSame('client-1042', $this->last()['headers']['idempotency-key']);
        $this->assertSame('Bearer key_test', $this->last()['headers']['authorization']);
        $this->assertSame('https://airboxhq.dev/connect/abc', $link['url']);
        $this->assertSame('2026-12-26T10:00:00Z', $link['expires_at']);
        $this->assertSame(['whatsapp'], $link['connected_channels']);
    }

    public function test_connect_link_create_without_params_sends_an_empty_object_and_no_idempotency_key(): void
    {
        $this->client->connectLink->create();

        $this->assertSame('{}', $this->last()['body']);
        $this->assertArrayNotHasKey('idempotency-key', $this->last()['headers']);
    }

    public function test_connect_link_get_and_revoke(): void
    {
        $link = $this->client->connectLink->get();

        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/connect_link', $this->last()['path']);
        $this->assertSame('2026-12-19T10:00:00Z', $link['created_at']);

        $this->assertNull($this->client->connectLink->revoke());
        $this->assertSame('DELETE', $this->last()['method']);
        $this->assertSame('/api/v1/connect_link', $this->last()['path']);
    }

    public function test_workspace_get_reads_the_current_workspace(): void
    {
        $workspace = $this->client->workspace->get();

        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/workspace', $this->last()['path']);
        $this->assertSame(['id' => 'ws_1', 'name' => 'Takhet'], $workspace['workspace']);
        $this->assertNull($workspace['claim_by']);
        $this->assertFalse($workspace['live']);
        $this->assertSame('claim', $workspace['to_go_live'][0]['step']);
    }

    public function test_the_workspace_client_refuses_an_account_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Use Airbox\AirboxAccount for an account key');

        new Client('abx_acct_secret');
    }

    public function test_a_workspace_key_required_error_carries_its_code(): void
    {
        $client = new Client('key_wrong', 'http://127.0.0.1:'.self::$port.'/api/v1');

        try {
            $client->workspace->get();
            $this->fail('Expected an exception.');
        } catch (AirboxException $e) {
            $this->assertSame('workspace_key_required', $e->errorCode);
            $this->assertSame(403, $e->status);
        }
    }

    private function account(): AirboxAccount
    {
        return new AirboxAccount('abx_acct_secret', 'http://127.0.0.1:'.self::$port.'/api/v1');
    }

    public function test_account_get(): void
    {
        $account = $this->account()->get();

        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/account', $this->last()['path']);
        $this->assertSame('Bearer abx_acct_secret', $this->last()['headers']['authorization']);
        $this->assertSame('airbox-php/0.10.0', $this->last()['headers']['user-agent']);
        $this->assertSame(2, $account['workspaces']);
        $this->assertNull($account['webhook']['url']);
    }

    public function test_account_workspaces_list_returns_the_data_array(): void
    {
        $workspaces = $this->account()->workspaces->list();

        $this->assertSame('/api/v1/account/workspaces', $this->last()['path']);
        $this->assertSame('ws_1', $workspaces[0]['id']);
        $this->assertFalse($workspaces[0]['live']);
    }

    public function test_account_workspaces_get_returns_the_channels(): void
    {
        $workspace = $this->account()->workspaces->get('ws_1');

        $this->assertSame('/api/v1/account/workspaces/ws_1', $this->last()['path']);
        $this->assertSame('whatsapp', $workspace['channels'][0]['channel']);
    }

    public function test_account_workspaces_create_returns_the_keys_once(): void
    {
        $workspace = $this->account()->workspaces->create('Client', ['idempotency_key' => 'client-1']);

        $this->assertSame('POST', $this->last()['method']);
        $this->assertSame('/api/v1/account/workspaces', $this->last()['path']);
        $this->assertSame(['name' => 'Client'], json_decode($this->last()['body'], true));
        $this->assertSame('client-1', $this->last()['headers']['idempotency-key']);
        $this->assertSame('abx_live_secret', $workspace['keys']['live']['key']);
        $this->assertSame('test', $workspace['keys']['test']['mode']);
    }

    public function test_account_workspaces_create_replay_has_no_keys(): void
    {
        $workspace = $this->account()->workspaces->create('Client', ['idempotency_key' => 'client-replay']);

        $this->assertSame('ws_2', $workspace['id']);
        $this->assertArrayNotHasKey('keys', $workspace);
    }

    public function test_account_connect_link_create_get_and_revoke(): void
    {
        $account = $this->account();
        $link = $account->connectLink->create('ws_1', ['language' => 'ru'], ['idempotency_key' => 'k1']);

        $this->assertSame('POST', $this->last()['method']);
        $this->assertSame('/api/v1/account/workspaces/ws_1/connect_link', $this->last()['path']);
        $this->assertSame(['language' => 'ru'], json_decode($this->last()['body'], true));
        $this->assertSame('k1', $this->last()['headers']['idempotency-key']);
        $this->assertSame('https://airboxhq.dev/connect/abc', $link['url']);

        $account->connectLink->get('ws_1');
        $this->assertSame('GET', $this->last()['method']);
        $this->assertSame('/api/v1/account/workspaces/ws_1/connect_link', $this->last()['path']);

        $this->assertNull($account->connectLink->revoke('ws_1'));
        $this->assertSame('DELETE', $this->last()['method']);
        $this->assertSame('/api/v1/account/workspaces/ws_1/connect_link', $this->last()['path']);
    }

    public function test_an_account_key_required_error_carries_its_code(): void
    {
        try {
            $this->account()->workspaces->get('forbidden');
            $this->fail('Expected an exception.');
        } catch (AirboxException $e) {
            $this->assertSame('account_key_required', $e->errorCode);
            $this->assertSame(403, $e->status);
            $this->assertSame('req_403a', $e->requestId);
        }
    }

    public function test_the_account_client_refuses_workspace_keys_and_an_empty_key(): void
    {
        foreach (['abx_live_x', 'abx_test_x'] as $key) {
            try {
                new AirboxAccount($key);
                $this->fail('Expected an exception.');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('Use Airbox\Client for a workspace key', $e->getMessage());
            }
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An account key is required.');

        new AirboxAccount('');
    }
}
