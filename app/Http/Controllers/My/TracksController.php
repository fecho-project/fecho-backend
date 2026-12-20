<?php

namespace App\Http\Controllers\My;

use App\Http\Requests\My\Tracks\BulkTagsRequest;
use App\Http\Requests\My\Tracks\CopyTracksRequest;
use App\Http\Requests\My\Tracks\DeleteTrackRequest;
use App\Http\Requests\My\Tracks\ImportTrackRequest;
use App\Http\Requests\My\Tracks\MoveTrackRequest;
use App\Jobs\FindLyrics;
use App\Jobs\ImportTrack;
use App\Services\AudioInfo;
use App\Services\Images;
use App\Services\Library;
use App\Services\World;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use App\Http\Requests\My\Tracks\UpdateTrackRequest;
use App\Http\Requests\My\Tracks\TrackTagsRequest;
use App\Models\Track;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\My\Tracks\CreateTrackRequest;
use App\Http\Resources\My\Tracks\TrackResource;
use App\Models\File;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Services\Lyrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

class TracksController
{
    public function index(Request $request)
    {
        $sort = $request->input('sort', 'created_at');
        $dir  = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        $query = auth()->user()->tracks()
            ->with(['playlist', 'track.audioFile', 'track.tags' => $this->onlyMyTags()])
            ->bySearch($request->input('search'))
            ->when($request->input('playlist_id'), function ($q, $playlistId) {
                $q->where('playlist_tracks.playlist_id', $playlistId);
            });

        $tagIds = array_slice((array) $request->input('tag_ids', []), 0, 10);

        foreach ($tagIds as $tagId) {
            $query->whereHas('track.tags', function ($q) use ($tagId) {
                $q->where('tags.id', $tagId)
                    ->where('tags.created_by', auth()->id());
            });
        }

        if ($sort === 'duration') {
            $query->orderBy(
                Track::select('duration')->whereColumn('tracks.id', 'playlist_tracks.track_id'),
                $dir
            );
        } elseif ($sort === 'name' || $sort === 'author') {
            $query->orderBy('playlist_tracks.' . $sort, $dir);
        } elseif ($sort === 'position') {
            $query->orderBy('playlist_tracks.position', $dir === 'asc' ? 'asc' : 'desc')
                ->orderBy('playlist_tracks.created_at', 'desc');
        } else {
            $query->orderBy('playlist_tracks.created_at', $dir);
        }

        return TrackResource::collection($query->get());
    }

    public function store(CreateTrackRequest $request, Library $library, AudioInfo $audioInfo, Images $images)
    {
        $uploaded = $request->file('audio');

        $originalName = $uploaded->getClientOriginalName();
        $mime         = $uploaded->getMimeType();
        $size         = $uploaded->getSize();

        $path = $uploaded->store('', 'audio');
        if (! $path) {
            return response()->json(['message' => 'Сервер не смог сохранить файл'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        try {
            $info = $audioInfo->read(Storage::disk('audio')->path($path));

            $coverId = null;
            if ($info['picture']) {
                try {
                    $coverId = $images->fromBinary($info['picture'])->id;
                } catch (\Throwable) {
                }
            }

            $playlistTrack = DB::transaction(function () use (
                $request, $path, $originalName, $mime, $size, $info, $coverId
            ) {
                $file = File::create([
                    'path'          => $path,
                    'original_name' => Str::limit($originalName, 255, ''),
                    'mime'          => $mime,
                    'size'          => $size,
                    'format'        => $info['format'],
                    'bitrate'       => $info['bitrate'],
                    'sample_rate'   => $info['sample_rate'],
                    'channels'      => $info['channels'],
                ]);

                $track = Track::create([
                    'name'          => Str::limit(
                        $request->input('name') ?: pathinfo($originalName, PATHINFO_FILENAME), 100, ''
                    ),
                    'author'        => $request->input('author') ?: 'Неизвестен',
                    'duration'      => $info['duration'] ?? 0,
                    'audio_file_id' => $file->id,
                    'cover_image_id' => $coverId,
                ]);

                $playlistIds = $request->validated('playlist_ids')
                    ?: array_filter([$request->validated('playlist_id')])
                    ?: [Playlist::where('created_by', Auth::id())->where('is_default', true)->value('id')];

                return collect($playlistIds)->map(fn (string $playlistId) => PlaylistTrack::create([
                    'playlist_id' => $playlistId,
                    'track_id'    => $track->id,
                    'name'        => $track->name,
                    'author'      => $track->author,
                ]))->first();
            });
        } catch (\Throwable $e) {
            Storage::disk('audio')->delete($path);
            $images->pruneUnused([$coverId ?? null]);
            throw $e;
        }

        $playlistTrack->load(['playlist', 'track']);
        $library->changed(auth()->id());
        FindLyrics::dispatch(auth()->id(), [$playlistTrack->track_id]);

        return new TrackResource($playlistTrack);
    }

    public function import(ImportTrackRequest $request, World $world, Library $library)
    {
        $source   = $request->validated('source');
        $sourceId = $request->validated('source_id');

        $track = Track::where('source_type', $source)->where('source_id', $sourceId)->first();
        $isNew = false;

        if (! $track) {
            $meta = $world->track($source, $sourceId);

            if (empty($meta['playable'])) {
                return response()->json(['message' => 'Источник не даёт скачать этот трек'], Response::HTTP_CONFLICT);
            }

            try {
                $track = Track::create([
                    'name'        => Str::limit($meta['title'] ?? 'Без названия', 100, ''),
                    'author'      => Str::limit($meta['author'] ?? 'Неизвестен', 100, ''),
                    'duration'    => $meta['duration'] ?? 0,
                    'source_type' => $source,
                    'source_id'   => $sourceId,
                    'source_url'  => isset($meta['page_url']) ? Str::limit($meta['page_url'], 500, '') : null,
                    'status'      => Track::STATUS_PENDING,
                ]);
                $isNew = true;
            } catch (UniqueConstraintViolationException) {
                $track = Track::where('source_type', $source)->where('source_id', $sourceId)->firstOrFail();
            }
        }

        $rows = DB::transaction(fn () => collect($request->validated('playlist_ids'))
            ->map(fn (string $playlistId) => PlaylistTrack::firstOrCreate(
                ['playlist_id' => $playlistId, 'track_id' => $track->id],
                ['name' => $track->name, 'author' => $track->author],
            )));

        $library->changed(auth()->id());

        if ($isNew) {
            ImportTrack::dispatch($track->id);
        }
        FindLyrics::dispatch(auth()->id(), [$track->id]);

        $rows->each->load(['playlist', 'track.tags' => $this->onlyMyTags()]);

        return TrackResource::collection($rows)
            ->response()
            ->setStatusCode($isNew ? Response::HTTP_ACCEPTED : Response::HTTP_OK);
    }

    public function update(UpdateTrackRequest $request, PlaylistTrack $track, Library $library)
    {
        $attributes = $request->validated();
        if (array_key_exists('note', $attributes)) {
            $attributes['note'] = trim((string) $attributes['note']) ?: null;
            $attributes['note_is_lyrics'] = false;
        }
        PlaylistTrack::where('track_id', $track->track_id)
            ->whereIn('playlist_id', auth()->user()->playlists()->select('id'))
            ->update($attributes);
        $library->changed(auth()->id());
        $track->refresh()->load(['playlist', 'track.tags' => $this->onlyMyTags()]);

        return new TrackResource($track);
    }

    public function findLyrics(PlaylistTrack $track, Lyrics $lyrics, Library $library)
    {
        abort_unless($track->playlist->created_by === auth()->id(), Response::HTTP_NOT_FOUND);

        $text = $lyrics->find($track->author ?? '', $track->name ?? '');
        if ($text === null) {
            return response()->json(['message' => 'Текст песни не нашли'], Response::HTTP_NOT_FOUND);
        }

        $old = trim((string) $track->note);
        $note = $old === '' ? $text : "$old\n\n$text";
        PlaylistTrack::where('track_id', $track->track_id)
            ->whereIn('playlist_id', auth()->user()->playlists()->select('id'))
            ->update(['note' => $note, 'note_is_lyrics' => $old === '']);
        $library->changed(auth()->id());

        return response()->json(['data' => ['text' => $text, 'note' => $note, 'note_is_lyrics' => $old === '']]);
    }

    public function stream(Request $request, PlaylistTrack $track, World $world)
    {
        abort_unless($track->playlist->isVisibleTo(auth()->id()), Response::HTTP_NOT_FOUND);

        $audio = $track->track;

        if ($request->query('via') === 'world' || ! $audio->isReady()) {
            abort_if($audio->source_type === null, Response::HTTP_NOT_FOUND);

            if ($request->boolean('download')) {
                return response()->json(['message' => 'Трек ещё скачивается на сервер'], Response::HTTP_CONFLICT);
            }

            return $world->stream($audio->source_type, $audio->source_id, $request);
        }

        $file = $audio->audioFile;
        abort_if($file === null, Response::HTTP_NOT_FOUND);

        $disposition = $request->boolean('download')
            ? HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $this->downloadName($track, $file->path),
                'track.' . (pathinfo($file->path, PATHINFO_EXTENSION) ?: 'mp3'),
            )
            : 'inline';

        if (! config('audio.x_accel')) {
            return response()->file(Storage::disk('audio')->path($file->path), [
                'Content-Type'        => $file->mime,
                'Content-Disposition' => $disposition,
            ]);
        }

        $encoded = implode('/', array_map('rawurlencode', explode('/', $file->path)));

        return response('', 200, [
            'Content-Type'        => $file->mime,
            'Content-Disposition' => $disposition,
            'X-Accel-Redirect'    => rtrim(config('audio.internal_location'), '/') . '/' . $encoded,
            'Accept-Ranges'       => 'bytes',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }

    private function downloadName(PlaylistTrack $track, string $path): string
    {
        $name = trim("{$track->author} - {$track->name}");
        $name = trim(preg_replace('~[\\\\/:*?"<>|]+~u', ' ', $name));

        return Str::limit($name, 150, '') . '.' . (pathinfo($path, PATHINFO_EXTENSION) ?: 'mp3');
    }

    public function tags(TrackTagsRequest $request, PlaylistTrack $track, Library $library)
    {
        $tagIds = $request->validated('tag_ids');
        $myTagIds = auth()->user()->tags()->pluck('id');

        DB::transaction(function () use ($track, $tagIds, $myTagIds) {
            $track->track->tags()->detach($myTagIds);
            $track->track->tags()->attach($tagIds);

            PlaylistTrack::where('track_id', $track->track_id)
                ->whereIn('playlist_id', auth()->user()->playlists()->select('id'))
                ->update(['updated_at' => now()]);
        });

        $library->changed(auth()->id());

        return response()->json(['data' => ['tag_ids' => $tagIds]]);
    }

    private function onlyMyTags(): \Closure
    {
        return fn ($q) => $q->where('tags.created_by', auth()->id());
    }

    public function copy(CopyTracksRequest $request, Library $library)
    {
        $me = auth()->id();
        $rows = DB::table('playlist_tracks')
            ->join('playlists', 'playlists.id', '=', 'playlist_tracks.playlist_id')
            ->whereIn('playlist_tracks.id', $request->validated('ids'))
            ->where(fn ($q) => $q
                ->where('playlists.created_by', $me)
                ->orWhere(fn ($q) => $q
                    ->where('playlists.is_public', true)
                    ->whereIn('playlists.created_by', DB::table('subscriptions')
                        ->select('target_id')->where('subscriber_id', $me)->whereNotNull('accepted_at'))
                )
            )
            ->get(['playlist_tracks.track_id', 'playlist_tracks.name', 'playlist_tracks.author', 'playlist_tracks.note', 'playlist_tracks.note_is_lyrics', 'playlist_tracks.cover_image_id', 'playlist_tracks.cover_hidden'])
            ->unique('track_id');

        $now = now();
        $insert = [];
        foreach ($request->validated('playlist_ids') as $playlistId) {
            $positions = PlaylistTrack::topPositions($playlistId, max(1, $rows->count()));

            foreach ($rows->values() as $i => $row) {
                $insert[] = [
                    'position'    => $positions[$i],
                    'id'          => strtolower((string) Str::ulid()),
                    'playlist_id' => $playlistId,
                    'track_id'    => $row->track_id,
                    'name'        => $row->name,
                    'author'      => $row->author,
                    'cover_image_id' => $row->cover_image_id,
                    'cover_hidden'   => $row->cover_hidden,
                    'note'           => $row->note,
                    'note_is_lyrics' => (bool) $row->note_is_lyrics,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }

        $added = 0;
        foreach (array_chunk($insert, 1000) as $chunk) {
            $added += DB::table('playlist_tracks')->insertOrIgnore($chunk);
        }

        $library->changed(auth()->id());
        $bare = $rows->whereNull('note')->pluck('track_id')->values()->all();
        if ($added && $bare) {
            FindLyrics::dispatch(auth()->id(), $bare);
        }

        return response()->json(['data' => ['added' => $added]]);
    }

    public function move(MoveTrackRequest $request, PlaylistTrack $track, Library $library)
    {
        $track->moveAfter($request->validated('after_id'));

        $library->changed(auth()->id());

        return response()->json(['data' => ['position' => $track->position]]);
    }

    public function bulkTags(BulkTagsRequest $request, Library $library)
    {
        $user = auth()->user();
        $myPlaylists = $user->playlists()->select('id');

        $trackIds = PlaylistTrack::whereIn('id', $request->validated('ids'))
            ->whereIn('playlist_id', $myPlaylists)
            ->distinct()
            ->pluck('track_id')
            ->all();

        $add = $request->validated('add');
        $remove = array_values(array_diff($request->validated('remove'), $add));

        DB::transaction(function () use ($trackIds, $add, $remove, $myPlaylists) {
            if ($remove) {
                DB::table('tag_track')->whereIn('track_id', $trackIds)->whereIn('tag_id', $remove)->delete();
            }

            $links = [];
            foreach ($trackIds as $trackId) {
                foreach ($add as $tagId) {
                    $links[] = ['tag_id' => $tagId, 'track_id' => $trackId];
                }
            }
            foreach (array_chunk($links, 1000) as $chunk) {
                DB::table('tag_track')->insertOrIgnore($chunk);
            }

            PlaylistTrack::whereIn('track_id', $trackIds)
                ->whereIn('playlist_id', $myPlaylists)
                ->update(['updated_at' => now()]);
        });

        $library->changed($user->id);

        return response()->json(['data' => ['tracks' => count($trackIds)]]);
    }

    public function destroy(DeleteTrackRequest $request, Library $library)
    {
        $ids = $request->validated('ids');

        $rows = auth()->user()->tracks()->whereIn('playlist_tracks.id', $ids);
        $trackIds = (clone $rows)->pluck('playlist_tracks.track_id')->unique()->all();
        $coverIds = (clone $rows)->pluck('playlist_tracks.cover_image_id')->all();

        $rows->delete();
        app(Images::class)->pruneUnused($coverIds);

        $library->pruneOrphans($trackIds);
        $library->changed(auth()->id());

        return response(["message" => "Треки удалены"], Response::HTTP_OK);
    }

}