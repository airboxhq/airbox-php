<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The Airbox API client. Make it with your API key, then call its resources: `$client->messages->send([...])`.
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api.airboxhq.dev/v1';

    public const VERSION = '0.10.0';

    public readonly Messages $messages;

    public readonly Templates $templates;

    public readonly Media $media;

    public readonly Contacts $contacts;

    public readonly Channels $channels;

    public readonly Test $test;

    public readonly Webhooks $webhooks;

    public readonly ConnectLink $connectLink;

    public readonly Workspace $workspace;

    private readonly string $baseUrl;

    /**
     * @param  string  $apiKey  A test key sends to the simulator, a live key to your connected channels.
     * @param  string|null  $baseUrl  Defaults to `AIRBOX_BASE_URL` from the environment, then to the production API.
     * @param  bool  $accountKey  Internal. Lets `AirboxAccount` reuse this transport with its `abx_acct_` key.
     */
    public function __construct(private readonly string $apiKey, ?string $baseUrl = null, bool $accountKey = false)
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('An API key is required.');
        }

        if (! $accountKey && str_starts_with($apiKey, 'abx_acct_')) {
            throw new \InvalidArgumentException('This is an account key (abx_acct_). Use Airbox\\AirboxAccount for an account key, and Client for a workspace key.');
        }

        $this->baseUrl = rtrim($baseUrl ?? (getenv('AIRBOX_BASE_URL') ?: self::DEFAULT_BASE_URL), '/');
        $this->messages = new Messages($this);
        $this->templates = new Templates($this);
        $this->media = new Media($this);
        $this->contacts = new Contacts($this);
        $this->channels = new Channels($this);
        $this->test = new Test($this);
        $this->webhooks = new Webhooks();
        $this->connectLink = new ConnectLink($this);
        $this->workspace = new Workspace($this);
    }

    /**
     * Sends one request and returns the decoded answer.
     *
     * @param  array<string, mixed>|null  $body  Sent as JSON.
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>|null  $multipart  Sent as `multipart/form-data` instead of `$body`. Values are strings or `CURLFile`/`CURLStringFile`.
     * @return array<string, mixed>
     *
     * @throws AirboxException When the API refuses the request or cannot be reached.
     */
    public function request(string $method, string $path, ?array $body = null, array $headers = [], ?array $multipart = null): array
    {
        $raw = $this->exchange($method, $path, $body, $headers, $multipart, 'application/json', $status);
        $data = $raw === '' ? [] : json_decode($raw, true);

        if (! is_array($data)) {
            throw new AirboxException('invalid_response', 'The API did not answer with JSON.', $status);
        }

        if ($status >= 400) {
            $this->fail($data, $status);
        }

        return $data;
    }

    /**
     * Sends one request and returns the answer's bytes as they came. An error status is decoded as JSON, as `request` does.
     *
     * @param  array<string, string>  $headers
     *
     * @throws AirboxException When the API refuses the request or cannot be reached.
     */
    public function requestBytes(string $method, string $path, array $headers = []): string
    {
        $raw = $this->exchange($method, $path, null, $headers, null, '*/*', $status);

        if ($status >= 400) {
            $data = json_decode($raw, true);

            if (! is_array($data)) {
                throw new AirboxException('invalid_response', 'The API did not answer with JSON.', $status);
            }

            $this->fail($data, $status);
        }

        return $raw;
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>|null  $multipart
     */
    private function exchange(string $method, string $path, ?array $body, array $headers, ?array $multipart, string $accept, ?int &$status): string
    {
        $lines = [
            'Authorization: Bearer '.$this->apiKey,
            'Accept: '.$accept,
            'User-Agent: airbox-php/'.self::VERSION,
        ];

        foreach ($headers as $name => $value) {
            $lines[] = $name.': '.$value;
        }

        $curl = curl_init($this->baseUrl.$path);
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ];

        if ($multipart !== null) {
            $options[CURLOPT_POSTFIELDS] = $multipart;
        } elseif ($body !== null) {
            $lines[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($body === [] ? new \stdClass() : $body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }

        $options[CURLOPT_HTTPHEADER] = $lines;
        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);

        if (! is_string($raw)) {
            throw new AirboxException('network_error', curl_error($curl));
        }

        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        return $raw;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AirboxException
     */
    private function fail(array $data, int $status): never
    {
        $error = is_array($data['error'] ?? null) ? $data['error'] : [];

        throw new AirboxException(
            (string) ($error['code'] ?? 'http_'.$status),
            (string) ($error['message'] ?? 'The request failed.'),
            $status,
            isset($error['request_id']) ? (string) $error['request_id'] : null,
        );
    }
}
