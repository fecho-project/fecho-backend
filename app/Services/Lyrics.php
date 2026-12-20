<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class Lyrics
{
    const API = 'https://lrclib.net/api/search';

    public function find(string $author, string $name, bool $strict = false): ?string
    {
        $results = $this->search(['artist_name' => $author, 'track_name' => $name]);
        if (! $results) {
            $results = $this->search(['q' => trim("$author $name")]);
        }

        $want = $this->norm($name);
        $best = null;
        foreach ($results as $r) {
            $text = trim((string) ($r['plainLyrics'] ?? ''));
            if ($text === '' || ! empty($r['instrumental'])) {
                continue;
            }
            if ($this->norm((string) ($r['trackName'] ?? '')) === $want) {
                return $text;
            }
            $best ??= $text;
        }

        return $strict ? null : $best;
    }

    private function search(array $query): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => CoverSearch::userAgent()])
                ->get(self::API, $query);
        } catch (Throwable) {
            return [];
        }

        return $response->successful() && is_array($response->json()) ? $response->json() : [];
    }

    private function norm(string $s): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower(preg_replace('/\s*[\(\[][^\)\]]*[\)\]]/u', '', $s))));
    }
}
