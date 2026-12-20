<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class CoverSearch
{
    const GOOD_SIDE = 400;

    const SOURCES = [
        'yandex'      => 30,
        'deezer'      => 100,
        'itunes_ru'   => 15,
        'itunes_us'   => 15,
        'musicbrainz' => 40,
    ];

    const COOLDOWN = 600;

    public static function userAgent(): string
    {
        $url = rtrim((string) config('app.url', ''), '/');

        return $url !== '' && ! str_contains($url, 'localhost') && ! str_contains($url, '127.0.0.1')
            ? "fecho/1.0 ( {$url} )"
            : 'fecho/1.0 ( https://github.com/fecho-project/fecho-backend )';
    }

    public function find(string $author, string $name): ?string
    {
        $author = $this->norm($author);
        $name = $this->norm($this->stripExtras($name));
        if ($author === '' || $name === '') {
            return null;
        }
        $term = "$author $name";

        $sources = array_values(array_filter(array_keys(self::SOURCES), fn ($s) => $this->allowed($s)));
        if (! $sources) {
            return null;
        }

        try {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($source) => $this->request($pool->as($source), $source, $author, $name, $term),
                $sources,
            ));
        } catch (Throwable) {
            return null;
        }

        foreach ($sources as $source) {
            $response = $responses[$source] ?? null;
            if (! $response instanceof Response) {
                continue;
            }
            if (in_array($response->status(), [403, 429, 503], true)) {
                Cache::put("cover-search:cooldown:$source", true, self::COOLDOWN);
                continue;
            }
            if ($response->status() === 451) {
                Cache::put("cover-search:cooldown:$source", true, 86400);
                continue;
            }
            if (! $response->successful()) {
                continue;
            }
            try {
                $url = $this->pick($source, $response, $author, $name);
                if ($url && ($image = $this->download($url))) {
                    return $image;
                }
            } catch (Throwable) {
            }
        }

        return null;
    }

    private function allowed(string $source): bool
    {
        if (Cache::has("cover-search:cooldown:$source")) {
            return false;
        }

        return RateLimiter::attempt("cover-search:$source", self::SOURCES[$source], fn () => true, 60) !== false;
    }

    private function request($http, string $source, string $author, string $name, string $term)
    {
        $http = $http->timeout(8)->withHeaders(['User-Agent' => self::userAgent(), 'Accept' => 'application/json']);

        return match ($source) {
            'yandex'      => $http->get('https://api.music.yandex.net/search', ['text' => $term, 'type' => 'track', 'page' => 0]),
            'deezer'      => $http->get('https://api.deezer.com/search', ['q' => $term, 'limit' => 10]),
            'itunes_ru'   => $http->get('https://itunes.apple.com/search', ['term' => $term, 'media' => 'music', 'entity' => 'song', 'country' => 'ru', 'limit' => 10]),
            'itunes_us'   => $http->get('https://itunes.apple.com/search', ['term' => $term, 'media' => 'music', 'entity' => 'song', 'country' => 'us', 'limit' => 10]),
            'musicbrainz' => $http->get('https://musicbrainz.org/ws/2/recording/', [
                'query' => sprintf('artist:"%s" AND recording:"%s"', $author, $name),
                'fmt'   => 'json',
                'limit' => 10,
            ]),
        };
    }

    private function pick(string $source, Response $response, string $author, string $name): ?string
    {
        $matches = fn (?string $artist, ?string $title) =>
            $this->same($author, $this->norm($artist ?? '')) && $this->same($name, $this->norm($this->stripExtras($title ?? '')));

        switch ($source) {
            case 'yandex':
                foreach ($response->json('result.tracks.results') ?? [] as $t) {
                    $artist = implode(' ', array_column($t['artists'] ?? [], 'name'));
                    $uri = $t['coverUri'] ?? $t['albums'][0]['coverUri'] ?? null;
                    if ($uri && $matches($artist, $t['title'] ?? null)) {
                        return 'https://' . str_replace('%%', '1000x1000', $uri);
                    }
                }
                return null;

            case 'deezer':
                foreach ($response->json('data') ?? [] as $t) {
                    $url = $t['album']['cover_xl'] ?? $t['album']['cover_big'] ?? null;
                    if ($url && $matches($t['artist']['name'] ?? null, $t['title_short'] ?? $t['title'] ?? null)) {
                        return $url;
                    }
                }
                return null;

            case 'itunes_ru':
            case 'itunes_us':
                foreach ($response->json('results') ?? [] as $t) {
                    $art = $t['artworkUrl100'] ?? null;
                    if ($art && $matches($t['artistName'] ?? null, $t['trackName'] ?? null)) {
                        return str_replace('100x100bb', '600x600bb', $art);
                    }
                }
                return null;

            case 'musicbrainz':
                foreach ($response->json('recordings') ?? [] as $r) {
                    $artist = implode(' ', array_column($r['artist-credit'] ?? [], 'name'));
                    $release = $r['releases'][0]['id'] ?? null;
                    if ($release && $matches($artist, $r['title'] ?? null)) {
                        return "https://coverartarchive.org/release/$release/front-500";
                    }
                }
                return null;
        }

        return null;
    }

    private function download(string $url): ?string
    {
        $image = Http::timeout(15)->withHeaders(['User-Agent' => self::userAgent()])->get($url);

        return $image->successful() && $image->body() !== '' ? $image->body() : null;
    }

    private function same(string $a, string $b): bool
    {
        $contains = fn (string $x, string $y) => $x !== '' && $y !== '' && (str_contains($x, $y) || str_contains($y, $x));

        return $contains($a, $b) || $contains($this->ascii($a), $this->ascii($b));
    }

    private function ascii(string $s): string
    {
        return $this->norm(Str::ascii($s));
    }

    private function stripExtras(string $s): string
    {
        return trim(preg_replace('/\s*[\(\[][^\)\]]*[\)\]]/u', '', $s));
    }

    private function norm(string $s): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower($s)));
    }
}
