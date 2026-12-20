<?php

namespace App\Services;

class AudioInfo
{
    public function read(string $path): array
    {
        $info = (new \getID3())->analyze($path);
        $audio = $info['audio'] ?? [];

        $bitrate = $audio['bitrate'] ?? $info['bitrate'] ?? null;
        $duration = isset($info['playtime_seconds']) ? (int) round($info['playtime_seconds']) : null;

        if ($bitrate !== null && $bitrate < 16000 && $duration && is_file($path)) {
            $bitrate = filesize($path) * 8 / $duration;
        }

        return [
            'duration'    => $duration,
            'format'      => isset($audio['dataformat'])
                ? ($audio['dataformat'] === 'mp4' ? 'm4a' : substr((string) $audio['dataformat'], 0, 10))
                : null,
            'bitrate'     => $bitrate ? min((int) round($bitrate / 1000), 65535) : null,
            'sample_rate' => isset($audio['sample_rate']) ? (int) $audio['sample_rate'] : null,
            'channels'    => isset($audio['channels']) ? min((int) $audio['channels'], 255) : null,
            'picture'     => $info['comments']['picture'][0]['data'] ?? null,
        ];
    }
}
