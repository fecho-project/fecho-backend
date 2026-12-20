<?php

namespace App\Services;

use App\Events\Library\LibraryChanged;
use App\Events\Library\TrackImportFailed;
use App\Models\File;
use App\Models\PlaylistTrack;
use App\Models\Track;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Library
{
    private array $notified = [];

    public function changed(string|iterable $userIds): void
    {
        foreach (is_string($userIds) ? [$userIds] : $userIds as $userId) {
            if ($userId && ! isset($this->notified[$userId])) {
                $this->notified[$userId] = true;
                event(new LibraryChanged($userId));
            }
        }
    }

    public function ownersOf(Track $track): array
    {
        return $track->playlistTracks()
            ->join('playlists', 'playlists.id', '=', 'playlist_tracks.playlist_id')
            ->distinct()
            ->pluck('playlists.created_by')
            ->all();
    }

    public function failImport(Track $track): void
    {
        $owners = $this->ownersOf($track);

        $this->deleteTracks([$track->id]);
        $this->changed($owners);

        foreach ($owners as $userId) {
            event(new TrackImportFailed($userId, $track->name, $track->author, $track->source_type, $track->source_id));
        }
    }

    public function pruneOrphans(?array $trackIds = null): int
    {
        $orphanIds = Track::query()
            ->when($trackIds !== null, fn ($q) => $q->whereIn('id', $trackIds))
            ->whereDoesntHave('playlistTracks')
            ->pluck('id')
            ->all();

        return $this->deleteTracks($orphanIds);
    }

    private function deleteTracks(array $trackIds): int
    {
        if (! $trackIds) {
            return 0;
        }

        $files = Track::whereIn('id', $trackIds)
            ->whereNotNull('audio_file_id')
            ->with('audioFile')
            ->get()
            ->pluck('audioFile')
            ->filter();

        $coverIds = Track::whereIn('id', $trackIds)->pluck('cover_image_id')
            ->merge(PlaylistTrack::whereIn('track_id', $trackIds)->pluck('cover_image_id'))
            ->all();

        DB::transaction(function () use ($trackIds, $files) {
            Track::whereIn('id', $trackIds)->delete();
            File::whereIn('id', $files->pluck('id'))->delete();
        });

        Storage::disk('audio')->delete($files->pluck('path')->all());
        app(Images::class)->pruneUnused($coverIds);

        return count($trackIds);
    }
}
