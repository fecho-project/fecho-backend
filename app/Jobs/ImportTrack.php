<?php

namespace App\Jobs;

use App\Models\File;
use App\Models\Track;
use App\Services\AudioInfo;
use App\Services\CoverSearch;
use App\Services\Images;
use App\Services\Library;
use App\Services\World;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportTrack implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [15, 60];

    public int $timeout = 900;

    public function __construct(public string $trackId)
    {
        $this->onQueue('imports');
    }

    public function handle(World $world, Library $library, AudioInfo $audioInfo, Images $images): void
    {
        $track = Track::find($this->trackId);

        if (! $track || $track->isReady()) {
            return;
        }

        $file = $world->download($track->source_type, $track->source_id, 'audio');
        $coverId = null;

        try {
            $info = $audioInfo->read(Storage::disk('audio')->path($file['path']));
            $duration = $info['duration'] ?: $track->duration;

            $coverId = $this->cover($world, $images, $track, $info['picture']);

            $file += [
                'format'      => $info['format'],
                'bitrate'     => $info['bitrate'],
                'sample_rate' => $info['sample_rate'],
                'channels'    => $info['channels'],
            ];

            $saved = DB::transaction(function () use ($file, $duration, $coverId) {
                $fresh = Track::lockForUpdate()->find($this->trackId);
                if (! $fresh) {
                    return null;
                }

                $fresh->update([
                    'audio_file_id'  => File::create($file)->id,
                    'duration'       => $duration,
                    'status'         => Track::STATUS_READY,
                    'cover_image_id' => $fresh->cover_image_id ?? $coverId,
                ]);

                return $fresh;
            });
        } catch (Throwable $e) {
            Storage::disk('audio')->delete($file['path']);
            $images->pruneUnused([$coverId]);
            throw $e;
        }

        if (! $saved) {
            Storage::disk('audio')->delete($file['path']);
            $images->pruneUnused([$coverId]);
            return;
        }

        $library->changed($library->ownersOf($saved));
    }

    private function cover(World $world, Images $images, Track $track, ?string $picture): ?string
    {
        try {
            $fromSource = $world->cover($track->source_type, $track->source_id);
        } catch (Throwable) {
            $fromSource = null;
        }

        $best = $images->side($fromSource) >= $images->side($picture) ? $fromSource : $picture;
        if ($images->side($best) < CoverSearch::GOOD_SIDE) {
            $found = app(CoverSearch::class)->find($track->author ?? '', $track->name ?? '');
            if ($images->side($found) > $images->side($best)) {
                $best = $found;
            }
        }

        try {
            return $best ? $images->fromBinary($best)->id : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function failed(?Throwable $e): void
    {
        $track = Track::find($this->trackId);

        if ($track && ! $track->isReady()) {
            app(Library::class)->failImport($track);
        }
    }
}
