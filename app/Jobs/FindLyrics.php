<?php

namespace App\Jobs;

use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Services\Library;
use App\Services\Lyrics;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class FindLyrics implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public string $userId, public array $trackIds)
    {
    }

    public function handle(Lyrics $lyrics, Library $library): void
    {
        $changed = false;

        foreach ($this->trackIds as $trackId) {
            $rows = PlaylistTrack::where('track_id', $trackId)
                ->whereIn('playlist_id', Playlist::where('created_by', $this->userId)->select('id'));

            $first = (clone $rows)->first();
            if (! $first || (clone $rows)->whereNotNull('note')->exists()) {
                continue;
            }

            $text = $lyrics->find($first->author ?? '', $first->name ?? '', strict: true);
            if ($text === null) {
                continue;
            }

            $changed = $rows->whereNull('note')->update(['note' => $text, 'note_is_lyrics' => true]) > 0 || $changed;
        }

        if ($changed) {
            $library->changed($this->userId);
        }
    }
}
