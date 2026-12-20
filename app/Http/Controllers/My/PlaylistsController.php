<?php

namespace App\Http\Controllers\My;

use App\Services\Images;
use App\Services\Library;
use App\Http\Requests\My\Playlist\PlaylistDeleteRequest;
use App\Http\Requests\My\Playlist\PlaylistSaveRequest;
use App\Http\Resources\My\Playlists\PlaylistResource;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlaylistsController
{
    public function index()
    {
        $playlists = auth()->user()->playlists()
            ->withTracksCount()
            ->orderByDesc('is_default')
            ->latest('created_at')
            ->get();

        return PlaylistResource::collection($playlists);
    }

    public function store(PlaylistSaveRequest $request)
    {
        $playlist = Playlist::create([
            ...$request->validated(),
            'is_default' => false,
        ]);

        $playlist->tracks_count = 0;

        app(Library::class)->changed(auth()->id());

        return (new PlaylistResource($playlist))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function copy(Playlist $playlist)
    {
        $me = auth()->id();
        abort_unless($playlist->isVisibleTo($me), Response::HTTP_NOT_FOUND, 'Плейлист не найден');

        $copy = DB::transaction(function () use ($playlist) {
            $copy = Playlist::create([
                'name'           => $playlist->name,
                'is_default'     => false,
                'cover_image_id' => $playlist->cover_image_id,
            ]);

            $now = now();
            $rows = PlaylistTrack::where('playlist_id', $playlist->id)
                ->get(['track_id', 'name', 'author', 'position', 'cover_image_id', 'cover_hidden'])
                ->map(fn ($r) => [
                    'id'             => strtolower((string) Str::ulid()),
                    'playlist_id'    => $copy->id,
                    'track_id'       => $r->track_id,
                    'name'           => $r->name,
                    'author'         => $r->author,
                    'position'       => $r->position,
                    'cover_image_id' => $r->cover_image_id,
                    'cover_hidden'   => $r->cover_hidden,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            foreach ($rows->chunk(1000) as $chunk) {
                DB::table('playlist_tracks')->insertOrIgnore($chunk->values()->all());
            }

            return $copy;
        });

        $copy->loadCount('playlistTracks as tracks_count');
        app(Library::class)->changed($me);

        return (new PlaylistResource($copy))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(PlaylistSaveRequest $request, Playlist $playlist)
    {
        $playlist->update($request->validated());
        $playlist->loadCount('playlistTracks as tracks_count');

        app(Library::class)->changed(auth()->id());

        return new PlaylistResource($playlist);
    }

    public function destroy(PlaylistDeleteRequest $request, Playlist $playlist)
    {
        $user = auth()->user();

        $coverIds = PlaylistTrack::where('playlist_id', $playlist->id)
            ->pluck('cover_image_id')->push($playlist->cover_image_id)->all();

        DB::transaction(function () use ($user, $playlist) {
            $default = $user->playlists()->where('is_default', true)->firstOrFail();

            $otherPlaylistIds = $user->playlists()
                ->whereKeyNot($playlist->id)
                ->pluck('id');

            $moving = PlaylistTrack::where('playlist_id', $playlist->id)
                ->whereNotIn(
                    'track_id',
                    PlaylistTrack::select('track_id')->whereIn('playlist_id', $otherPlaylistIds)
                )
                ->orderBy('position')
                ->orderByDesc('created_at')
                ->pluck('id');

            if ($moving->isNotEmpty()) {
                $positions = PlaylistTrack::topPositions($default->id, $moving->count());

                foreach ($moving as $i => $id) {
                    PlaylistTrack::whereKey($id)->update([
                        'playlist_id' => $default->id,
                        'position'    => $positions[$i],
                    ]);
                }
            }

            $playlist->delete();
        });

        app(Images::class)->pruneUnused($coverIds);

        app(Library::class)->changed(auth()->id());

        return response()->noContent();
    }
}
