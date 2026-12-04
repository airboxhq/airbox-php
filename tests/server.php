<?php

declare(strict_types=1);

// Router for `php -S`. Records each request as a JSON line in the file named by AIRBOX_TEST_LOG, then answers with a fixed body.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$rawPath = explode('?', $_SERVER['REQUEST_URI'])[0];
$rawQuery = explode('?', $_SERVER['REQUEST_URI'], 2)[1] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$files = [];

foreach ($_FILES as $name => $file) {
    $files[$name] = [
        'name' => $file['name'],
        'type' => $file['type'],
        'content' => base64_encode((string) file_get_contents($file['tmp_name'])),
    ];
}

file_put_contents((string) getenv('AIRBOX_TEST_LOG'), json_encode([
    'method' => $method,
    'path' => $rawPath,
    'query' => $rawQuery,
    'headers' => array_change_key_case(getallheaders(), CASE_LOWER),
    'body' => file_get_contents('php://input'),
    'post' => $_POST,
    'files' => $files,
], JSON_THROW_ON_ERROR)."\n", FILE_APPEND);

function reply(int $status, mixed $body, string $type = 'application/json'): never
{
    http_response_code($status);
    header('Content-Type: '.$type);
    header('X-Request-Id: req_test');
    echo is_string($body) ? $body : json_encode($body);
    exit;
}

$prefix = '/api/v1';

match (true) {
    $method === 'POST' && $rawPath === $prefix.'/messages' => reply(201, ['id' => 'msg_1', 'status' => 'queued']),
    $method === 'GET' && $rawPath === $prefix.'/messages/msg_1' => reply(200, ['id' => 'msg_1', 'status' => 'delivered']),
    $method === 'GET' && $rawPath === $prefix.'/messages/missing' => reply(404, ['error' => ['code' => 'not_found', 'message' => 'No such message.', 'request_id' => 'req_err']]),
    $method === 'GET' && $rawPath === $prefix.'/templates' => reply(200, ['data' => [['name' => 'order_ready', 'language' => 'ru']]]),
    $method === 'POST' && $rawPath === $prefix.'/media' => reply(201, ['id' => 'med_1', 'channel' => 'whatsapp']),
    $method === 'GET' && $rawPath === $prefix.'/media/med_1' => reply(200, "\x00\x01\xff binary \x89PNG", 'image/png'),
    $method === 'GET' && $rawPath === $prefix.'/media/gone' => reply(404, ['error' => ['code' => 'media_expired', 'message' => 'The file expired.', 'request_id' => 'req_gone']]),
    $method === 'POST' && $rawPath === $prefix.'/contacts/%2B77011234567/consent' => reply(201, ['phone' => '+77011234567', 'granted' => true]),
    $method === 'DELETE' && $rawPath === $prefix.'/contacts/%2B77011234567/consent' => reply(200, ['phone' => '+77011234567', 'granted' => false]),
    $method === 'GET' && $rawPath === $prefix.'/contacts' => reply(200, ['data' => [['id' => 'c1', 'phone' => '+77011234567']], 'has_more' => false]),
    $method === 'GET' && $rawPath === $prefix.'/contacts/c1' => reply(200, ['id' => 'c1', 'name' => 'Asel', 'phone' => '+77011234567', 'consent' => true]),
    $method === 'GET' && $rawPath === $prefix.'/contacts/missing' => reply(404, ['error' => ['code' => 'not_found', 'message' => 'No such contact.', 'request_id' => 'req_nf']]),
    $method === 'GET' && $rawPath === $prefix.'/contacts/c1/messages' => reply(200, ['data' => [['direction' => 'outbound', 'id' => 'm2', 'to' => '+77011234567'], ['direction' => 'inbound', 'id' => 'm1', 'from' => '+77011234567']], 'has_more' => true]),
    $method === 'GET' && $rawPath === $prefix.'/channels' => reply(200, ['data' => [['channel' => 'whatsapp', 'status' => 'connected']]]),
    $method === 'POST' && $rawPath === $prefix.'/test/inbound' => reply(201, ['id' => 'in_1', 'from' => '+77011234567']),
    default => reply(404, ['error' => ['code' => 'not_found', 'message' => 'Unknown route.']]),
};
