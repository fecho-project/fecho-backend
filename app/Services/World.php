<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class World
{
    public function enabled(): bool
    {
        return config('world.url') !== '';
    }

    public function sources(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return Cache::remember(
            'world.sources',
            now()->addMinutes(config('world.sources_cache_minutes')),
            fn () => $this->json($this->get('sources')),
        );
    }

    public function sourceIds(): array
    {
        return array_column($this->sources(), 'id');
    }

    public function search(string $source, string $query): array
    {
        return $this->json(
            $this->get('sources/' . rawurlencode($source) . '/search', ['q' => $query])
        )['items'] ?? [];
    }

    public function track(string $source, string $sourceId): array
    {
        return $this->json($this->get($this->trackPath($source, $sourceId)));
    }

    public function cover(string $source, string $sourceId): ?string
    {
        $response = $this->get($this->trackPath($source, $sourceId) . '/cover');

        if ($response->status() === 404) {
            return null;
        }
        if (! $response->successful()) {
            $this->json($response);
        }

        return $response->body();
    }

    public function stream(string $source, string $sourceId, Request $request): StreamedResponse
    {
        $range = $request->header('Range');

        try {
            $response = $this->http()
                ->withHeaders($range ? ['Range' => $range] : [])
                ->timeout(0)
                ->withOptions(['stream' => true, 'read_timeout' => 30])
                ->get($this->trackPath($source, $sourceId) . '/stream');
        } catch (ConnectionException) {
            $this->unavailable();
        }

        if (! in_array($response->status(), [200, 206], true)) {
            $this->json($response);
        }

        $body = $response->toPsrResponse()->getBody();

        $headers = array_filter([
            'Content-Type'   => $response->header('Content-Type') ?: 'audio/mpeg',
            'Content-Length' => $response->header('Content-Length'),
            'Content-Range'  => $response->header('Content-Range'),
            'Accept-Ranges'  => 'bytes',
            'Cache-Control'  => 'private, max-age=3600',
            'X-Accel-Buffering' => 'no',
        ]);

        return response()->stream(function () use ($body) {
            set_time_limit(0);

            while (! $body->eof()) {
                echo $body->read(64 * 1024);
                flush();

                if (connection_aborted()) {
                    break;
                }
            }

            $body->close();
        }, $response->status(), $headers);
    }

    public function download(string $source, string $sourceId, string $disk): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'world');

        try {
            $response = $this->http()
                ->timeout(600)
                ->sink($tmp)
                ->get($this->trackPath($source, $sourceId) . '/download');
        } catch (ConnectionException) {
            @unlink($tmp);
            $this->unavailable();
        }

        if (! $response->successful()) {
            @unlink($tmp);
            $this->json($response);
        }

        $mime = Str::before($response->header('Content-Type') ?: 'audio/mpeg', ';');
        $originalName = $this->filenameFrom($response->header('Content-Disposition'))
            ?? "{$source}-{$sourceId}." . $this->extensionFor($mime);

        $path = Str::ulid() . '.' . (pathinfo($originalName, PATHINFO_EXTENSION) ?: $this->extensionFor($mime));

        $stream = fopen($tmp, 'rb');
        $written = Storage::disk($disk)->writeStream($path, $stream);
        fclose($stream);
        if (! $written) {
            @unlink($tmp);
            throw new \RuntimeException("Не удалось сохранить файл $path");
        }

        $size = filesize($tmp);
        @unlink($tmp);

        return [
            'path'          => $path,
            'mime'          => $mime,
            'size'          => $size,
            'original_name' => Str::limit($originalName, 250, ''),
        ];
    }

    private function get(string $path, array $query = []): ClientResponse
    {
        try {
            return $this->http()->get($path, $query);
        } catch (ConnectionException) {
            $this->unavailable();
        }
    }

    private function http(): PendingRequest
    {
        if (! $this->enabled()) {
            throw new HttpResponseException(response()->json(
                ['message' => 'Внешние источники не подключены'],
                503,
            ));
        }

        return Http::baseUrl(config('world.url'))
            ->withHeaders(array_filter(['X-World-Key' => config('world.key')]))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(config('world.timeout'))
            ->throwIf(false);
    }

    private function trackPath(string $source, string $sourceId): string
    {
        return 'sources/' . rawurlencode($source) . '/tracks/' . rawurlencode($sourceId);
    }

    private function json(ClientResponse $response): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        $status  = $response->status();
        $message = $response->json('message');

        throw new HttpResponseException(response()->json(
            ['message' => $message ?: 'Сервис внешних источников ответил ошибкой'],
            $status >= 500 ? 502 : $status,
        ));
    }

    private function unavailable(): never
    {
        throw new HttpResponseException(response()->json(
            ['message' => 'Сервис внешних источников недоступен'],
            502,
        ));
    }

    private function filenameFrom(?string $disposition): ?string
    {
        if ($disposition && preg_match("/filename\*=UTF-8''([^;]+)/i", $disposition, $m)) {
            return rawurldecode($m[1]);
        }

        return null;
    }

    private function extensionFor(string $mime): string
    {
        return match ($mime) {
            'audio/mp4', 'audio/x-m4a', 'audio/aac' => 'm4a',
            'audio/webm'                            => 'webm',
            'audio/ogg', 'audio/opus'               => 'ogg',
            'audio/flac', 'audio/x-flac'            => 'flac',
            default                                 => 'mp3',
        };
    }
}
