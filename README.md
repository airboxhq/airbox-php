# Airbox PHP SDK

Send WhatsApp and Instagram messages with [Airbox](https://airboxhq.dev) from PHP: one REST API for both.

The [docs](https://airboxhq.dev/docs) cover every call, and [llms-full.txt](https://airboxhq.dev/llms-full.txt) gives a coding agent the whole API in one file.

Version 0.3.4 covers the whole API: messages, templates, media, contacts, channels and the test endpoint.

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

The same goes for `sendImage`, `sendVideo`, `sendAudio` and `sendVoice`. Give each a `url` or a `mediaId`. Images and videos take a `caption` too.

```php
$client->messages->sendImage(['to' => '+77011234567', 'url' => 'https://example.com/order.jpg', 'caption' => 'Your order']);
```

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

## Test

```php
$client->test->inbound([
    'from' => '+77011234567',
    'text' => ['body' => 'Hello! When will my order be ready?'],
    'name' => 'Asel',
]);
```

Only a test key may call it. A live key gets the `test_key_required` error.

## Errors

A refused request throws `Airbox\AirboxException` with the API's own code and the request id:

```php
try {
    $client->messages->sendText(['to' => '+77011234567', 'body' => 'Hi']);
} catch (Airbox\AirboxException $e) {
    echo $e->errorCode, ': ', $e->getMessage(), ' (', $e->requestId, ')';
}
```

`$e->status` is the HTTP status. A request that never reached the API throws with the code `network_error`.

## Tests

```bash
composer install
vendor/bin/phpunit
```

The tests need no network. They run against a small local server.

## License

MIT
