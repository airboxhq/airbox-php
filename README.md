# Airbox PHP SDK

WhatsApp and Instagram messages through one REST API, from PHP.

> Early release (0.1.0): sending and reading messages. Media, templates, consent and channels come next.

## Install

```bash
composer require airboxhq/airbox-php
```

PHP 8.1 or newer, with the `curl` and `json` extensions.

## Send a message

```php
<?php

require __DIR__.'/vendor/autoload.php';

$client = new Airbox\Client(getenv('WHATSAPP_API_KEY'));

$data = $client->messages->send([
    'to' => '+77011234567',
    'channel' => 'whatsapp',
    'type' => 'text',
    'text' => ['body' => 'Your order is ready'],
], ['idempotency_key' => 'order-1042']);

print_r($data);
```

A test key sends to the simulator, so you can try every call before connecting a number.

## Read a message back

```php
$message = $client->messages->get($data['id']);

echo $message['status'];
```

## Errors

A refused request throws `Airbox\AirboxException` with the API's own code and the request id:

```php
try {
    $client->messages->send([...]);
} catch (Airbox\AirboxException $e) {
    echo $e->errorCode, ': ', $e->getMessage(), ' (', $e->requestId, ')';
}
```

## License

MIT
