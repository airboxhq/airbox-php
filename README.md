# Airbox PHP SDK

Send WhatsApp and Instagram messages with [Airbox](https://airboxhq.dev) from PHP: one REST API for both.

The [docs](https://airboxhq.dev/docs) cover the API, [this SDK's page](https://airboxhq.dev/docs/sdks/php) shows every call in it with its endpoint, and [llms-full.txt](https://airboxhq.dev/llms-full.txt) gives a coding agent the whole API in one file.

Version 0.10.0 covers the whole API: messages, templates, media, contacts, channels, connect links, the workspace, the account key, the test endpoint and webhook verification, with each event saying test or live and carrying its id. A WhatsApp customer who shares no phone number is reached by their `user_id`, and a reaction, an edit and a reply to a story each come as their own event or field.

## Install

```bash
composer require airboxhq/airbox-php
```

PHP 8.1 or newer, with the `curl` and `json` extensions.

## Make the client

```php
<?php

require __DIR__.'/vendor/autoload.php';

$client = new Airbox\Client(getenv('AIRBOX_API_KEY'));
```

A test key sends to the simulator, so you can try every call before connecting a number. Set `AIRBOX_BASE_URL` or pass a second argument to use another API address.

The shortcuts take camelCase (`mediaId`) or the API's snake_case (`media_id`). `send()` sends its body as given, in the API's own keys. Answers keep the API's own keys.

## Messages

```php
$message = $client->messages->sendText(
    ['to' => '+77011234567', 'body' => 'Your order is ready'],
    ['idempotency_key' => 'order-1042'],
);

echo $client->messages->get($message['id'])['status'];
```

`sendText` answers on the channel the customer last wrote on. Pass `'channel' => 'whatsapp'` to choose one.

The same goes for `sendImage`, `sendVideo`, `sendAudio`, `sendVoice` and `sendDocument`. Give each a `url` or a `mediaId`. Images, videos and documents take a `caption` too, and a document a `filename`.

```php
$client->messages->sendImage(['to' => '+77011234567', 'url' => 'https://example.com/order.jpg', 'caption' => 'Your order']);
```

`sendButtons`, `sendList` and `sendLocation` send reply buttons, a list to choose from and a point on the map. Lists and locations go on WhatsApp only.

```php
$client->messages->sendButtons([
    'to' => '+77011234567',
    'body' => 'Your order is ready. When will you pick it up?',
    'options' => [
        ['id' => 'pickup-today', 'title' => 'Today'],
        ['id' => 'pickup-tomorrow', 'title' => 'Tomorrow'],
    ],
]);
```

A tap comes back in `message.received` as `button_reply`, with your `id` and the message it answers in `reply_to`. A choice in a list comes back as `list_reply`.

`send` takes the whole body of `POST /messages` as you write it.

## Templates

```php
$templates = $client->templates->list();

$client->templates->send('order_ready', [
    'to' => '+77011234567',
    'language' => 'ru',
    'parameters' => ['1042'],
]);
```

`parameters` is a list of strings or a map of strings. Templates go out on WhatsApp.

## Media

```php
$media = $client->media->upload('/path/to/order.jpg');

$client->messages->sendImage(['to' => '+77011234567', 'mediaId' => $media['id']]);

file_put_contents('copy.jpg', $client->media->download($media['id']));
```

`upload` takes a path or a string of bytes. For bytes, pass `['filename' => 'order.jpg', 'content_type' => 'image/jpeg']` as the second argument. `download` returns the file's bytes.

## Webhooks

Airbox calls your webhook when a customer writes, a message changes status or a channel changes. Check each call
before you trust it. `Airbox\Webhook::verify` needs no API key, only the signing secret of the webhook, which starts
with `whsec_`. Set it as `AIRBOX_WEBHOOK_SECRET` or pass it as the third argument.

```php
<?php

use Airbox\Events\MessageReceived;
use Airbox\Webhook;
use Airbox\WebhookVerificationException;

try {
    $event = Webhook::verify(file_get_contents('php://input'), getallheaders());
} catch (WebhookVerificationException) {
    http_response_code(400);

    exit;
}

if ($event instanceof MessageReceived) {
    echo $event->data['from'], ': ', $event->data['text']['body'];
}

http_response_code(200);
```

A WhatsApp customer who shared no phone number arrives with `from` set to `null` and a `user_id`, such as `KZ.13491208655302741918`, and maybe a `username`. Answer them with the `user_id` in `to`:

```php
if ($event instanceof MessageReceived) {
    $to = $event->data['from'] ?? $event->data['user_id'];
    $client->messages->sendText(['to' => $to, 'body' => 'Thanks, we got it']);
}
```

Messages, contacts, calls and call permissions carry `user_id` and `username` the same way, and a contact's or call's `phone` can be `null`.

Pass the raw body exactly as it arrived. A body decoded and encoded again no longer matches the signature. `$headers`
is an array of names to strings or to lists of strings, as `getallheaders()` or a PSR-7 request gives them, in any
case. `$client->webhooks->verify(...)` takes the same arguments.

A webhook that does not verify throws `WebhookVerificationException`, so answer 400. A missing or invalid secret
throws `InvalidArgumentException`, because that is a mistake in your setup. A timestamp more than 300 seconds from
your clock is refused. Pass `600` as the fourth argument to change it.

The event has `id`, `type`, `mode`, `timestamp`, `workspace` and `data`, with `data` as the API sends it. `id` is the
`webhook-id` header, the same on every retry, so skip an id you have handled. `mode` is `test` for the simulator and
the test event, `live` for real channels, so one address can hear both. It is `null` on events sent before
12 December 2026. The classes in
`Airbox\Events`:

- `MessageReceived` for `message.received`, with the inbound message in `data`.
- `MessageReaction` for `message.reaction`, with the reaction in `data`.
- `MessageEdited` for `message.edited`, with the edit in `data`.
- `MessageStatus` and `MessageRefused` for `message.status` and `message.refused`, with the message.
- `ChannelUpdated` for `channel.updated`, with the channel.
- `WebhookTest` for `webhook.test`, with `['message' => string]`.

A type this version does not know comes back as a plain `Airbox\WebhookEvent`, with `data` untouched, so a new event
never breaks your receiver. The [webhook docs](https://airboxhq.dev/docs/webhooks) list every event.

To try a receiver on your computer, the [Airbox CLI](https://github.com/airboxhq/cli) forwards your workspace's test
events to it, signed as Airbox signs them. It takes a test key from `AIRBOX_API_KEY` and saves the listen secret as
`AIRBOX_WEBHOOK_SECRET` in `.env`:

```bash
npx -y @airboxhq/cli webhooks listen --forward-to http://localhost:8000/airbox/webhook
```

## Contacts

```php
$page = $client->contacts->list(['phone' => '+77011234567']);
print_r($page['data']);

$contact = $client->contacts->get($page['data'][0]['id']);

$conversation = $client->contacts->listMessages($contact['id'], ['limit' => 50]);
print_r(array_column($conversation['data'], 'direction'));

$client->contacts->grantConsent('+77011234567');
$client->contacts->withdrawConsent('+77011234567');
```

`list` and `listMessages` return a page, `['data' => [...], 'has_more' => bool]`, newest first for messages. Pass the `id` of the last item as `after` to get the next page, and `limit` (1 to 100) to size it. Params you leave out are not sent.

Record consent only when the customer really gave it.

## Channels

```php
foreach ($client->channels->list() as $channel) {
    echo $channel['channel'], ': ', $channel['status'], PHP_EOL;
}
```

## Workspace

```php
$workspace = $client->workspace->get();
echo $workspace['workspace']['name'], ' live: ', var_export($workspace['live'], true), PHP_EOL;

foreach ($workspace['to_go_live'] as $step) {
    echo $step['step'], ' by ', $step['by'], ': ', $step['done'] ? 'done' : 'open', PHP_EOL;
}
```

`get` answers `workspace` (`id` and `name`), `claim_by`, `live` and `to_go_live`, the steps left to go live.

## Connect link

One page where your client connects its WhatsApp number and Instagram account, and signs in at Meta, never at Airbox.

```php
$link = $client->connectLink->create([
    'language' => 'en',
    'phone' => ['display_name' => 'Takhet', 'category' => 'RETAIL', 'description' => 'Home goods'],
], ['idempotency_key' => 'client-1042']);

echo $link['url'], ' until ', $link['expires_at'], PHP_EOL;

$link = $client->connectLink->get();
print_r($link['connected_channels']);

$client->connectLink->revoke();
```

`create` takes the body of `POST /v1/connect_link` in the API's own keys and replaces the open link. It needs a live key, a test key gets the `live_key_required` error. The link works for 7 days, once for each channel, and `channel.updated` tells you when a channel connects. `phone` takes `display_name`, `category` and `description` together. The same `idempotency_key` with the same body within 24 hours returns the first link. `revoke` answers with nothing.

## Account key

An account key (`abx_acct_`) works on the account's workspaces instead of on one workspace. Use `AirboxAccount` for it. `Client` refuses an account key, and `AirboxAccount` refuses a workspace key.

```php
$account = new Airbox\AirboxAccount(getenv('AIRBOX_ACCOUNT_KEY'));

$info = $account->get();
echo $info['name'], ': ', $info['workspaces'], ' workspaces', PHP_EOL;

$workspace = $account->workspaces->create('Takhet', ['idempotency_key' => 'client-1042']);
$liveKey = $workspace['keys']['live']['key'];
$testKey = $workspace['keys']['test']['key'];

foreach ($account->workspaces->list() as $item) {
    echo $item['id'], ' ', $item['name'], PHP_EOL;
}

$detail = $account->workspaces->get($workspace['id']);
print_r(array_column($detail['channels'], 'status'));

$link = $account->connectLink->create($workspace['id'], ['language' => 'en']);
$account->connectLink->get($workspace['id']);
$account->connectLink->revoke($workspace['id']);
```

`workspaces->create` answers with `keys`, a `live` and a `test` key, and only once. The keys are absent from an idempotent replay of the same call, so save them from the first answer. `list` returns the workspaces, each with `id`, `name`, `live` and `to_go_live`, and `get` adds its `channels`. The connect link calls take the workspace id first and are otherwise the ones above. Set `AIRBOX_BASE_URL` or pass a second argument to use another API address.

A call made with the wrong kind of key gets a 403 with the code `account_key_required` or `workspace_key_required`, readable as `$e->errorCode`.

## Test

```php
$client->test->inbound([
    'from' => '+77011234567',
    'text' => ['body' => 'Hello! When will my order be ready?'],
    'name' => 'Asel',
]);
```

`from` takes a WhatsApp `user_id` too, to make up a customer with no number.

Only a test key may call it. A live key gets the `test_key_required` error. With `'type' => 'button_reply'` and `'button_reply' => ['id' => ..., 'title' => ...]` it taps the last buttons the test key sent that number, and `list_reply` and `location` work the same way. `'type' => 'reaction'` with `'reaction' => ['message_id' => ..., 'emoji' => ..., 'action' => 'added']` answers a reaction, `'type' => 'edit'` with `'edit' => ['message_id' => ..., 'text' => ...]` an edit, and `'reply_to' => ['type' => 'story', 'id' => ..., 'url' => ...]` on a text makes it a story reply.

A message from Instagram can answer a story, so `reply_to` in a `MessageReceived` event is `['type' => 'story', 'id' => ..., 'url' => ...]` or `null`, and `edited_at` is when the customer last edited it, `null` when they never did.

## Errors

A refused request throws `Airbox\AirboxException` with the API's own code and the request id:

```php
try {
    $client->messages->sendText(['to' => '+77011234567', 'body' => 'Hi']);
} catch (Airbox\AirboxException $e) {
    echo $e->errorCode, ': ', $e->getMessage(), ' (', $e->requestId, ')';
}
```

`$e->status` is the HTTP status. A request that never reached the API throws with the code `network_error`. A message that can only go to a phone number, such as an authentication template for a customer with none, gets `phone_required`, and a `user_id` the workspace has never seen gets `recipient_unknown`.

## Tests

```bash
composer install
vendor/bin/phpunit
```

The tests need no network. They run against a small local server.

## License

MIT
