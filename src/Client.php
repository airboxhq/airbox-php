<?php

declare(strict_types=1);

namespace Airbox;

/**
 * The Airbox API client. Make it with your API key, then call its resources: `$client->messages->send([...])`.
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://crm.fintelligence.kz/api/v1';

    public const VERSION = '0.1.0';

    public readonly Messages $messages;

    private readonly string $baseUrl;

    /**
     * @param  string  $apiKey  A test key sends to the simulator, a live key to your connected channels.
     * @param  string|null  $baseUrl  Defaults to `AIRBOX_BASE_URL` from the environment, then to the production API.
     */
    public function __construct(private readonly string $apiKey, ?string $baseUrl = null)
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('An API key is required.');
        }

        $this->baseUrl = rtrim($baseUrl ?? (getenv('AIRBOX_BASE_URL') ?: self::DEFAULT_BASE_URL), '/');
        $this->messages = new Messages($this);
    }

    /**
     * Sends one request and returns the decoded answer.
     *
     * @param  array<string, mixed>|null  $body  Sent as JSON.
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     *
     * @throws AirboxException When the API refuses the request or cannot be reached.
     */
    public function request(string $method, string $path, ?array $body = null, array $headers = []): array
    {
        $lines = [
            'Authorization: Bearer '.$this->apiKey,
            'Accept: application/json',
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

        if ($body !== null) {
            $lines[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }

        $options[CURLOPT_HTTPHEADER] = $lines;
        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);

        if (! is_string($raw)) {
            throw new AirboxException('network_error', curl_error($curl));
        }

        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $data = $raw === '' ? [] : json_decode($raw, true);

        if (! is_array($data)) {
            throw new AirboxException('invalid_response', 'The API did not answer with JSON.', $status);
        }

        if ($status >= 400) {
            $error = is_array($data['error'] ?? null) ? $data['error'] : [];

            throw new AirboxException(
                (string) ($error['code'] ?? 'http_'.$status),
                (string) ($error['message'] ?? 'The request failed.'),
                $status,
                isset($error['request_id']) ? (string) $error['request_id'] : null,
            );
        }

        return $data;
    }
}
