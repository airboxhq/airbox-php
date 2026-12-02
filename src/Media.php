<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Media: upload a file to send by its id, and download one back.
 */
final class Media
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Uploads a file. `$file` is a path to a file, or a string of bytes.
     * The filename comes from the path, else `filename`, else `file`.
     * The content type comes from `content_type` (or `contentType`), else the filename's extension, else `application/octet-stream`.
     *
     * @param  string  $file  A path to a readable file, or the file's bytes.
     * @param  array{channel?: string, filename?: string, content_type?: string, contentType?: string}  $options
     * @return array<string, mixed> The media, with its id.
     */
    public function upload(string $file, array $options = []): array
    {
        $isPath = $file !== '' && ! str_contains($file, "\0") && strlen($file) < 4096 && is_file($file);
        $filename = $options['filename'] ?? ($isPath ? basename($file) : 'file');
        $type = $options['content_type'] ?? $options['contentType'] ?? ($isPath ? $this->guessType($file) : null) ?? 'application/octet-stream';

        $part = $isPath
            ? new \CURLFile($file, $type, $filename)
            : new \CURLStringFile($file, $filename, $type);

        return $this->client->request('POST', '/media', null, [], [
            'file' => $part,
            'channel' => $options['channel'] ?? 'whatsapp',
        ]);
    }

    /**
     * A file's bytes.
     */
    public function download(string $id): string
    {
        return $this->client->requestBytes('GET', '/media/'.rawurlencode($id));
    }

    private function guessType(string $path): ?string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'mp4' => 'video/mp4',
            '3gp' => 'video/3gpp',
            'aac' => 'audio/aac',
            'amr' => 'audio/amr',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'ogg', 'opus' => 'audio/ogg',
            'pdf' => 'application/pdf',
            default => null,
        };
    }
}
