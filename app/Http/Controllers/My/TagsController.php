<?php

namespace App\Http\Controllers\My;

use App\Services\Library;
use App\Models\PlaylistTrack;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\My\Tag\TagDeleteRequest;
use App\Http\Requests\My\Tag\TagSaveRequest;
use App\Http\Resources\My\Tags\TagResource;
use App\Models\Tag;
use Illuminate\Http\Response;

class TagsController
{
    public function index()
    {
        $tags = auth()->user()->tags()
            ->withCount('tracks')
            ->orderBy('name')
            ->get();

        return TagResource::collection($tags);
    }

    public function store(TagSaveRequest $request)
    {
        $tag = Tag::create($request->validated());
        $tag->tracks_count = 0;

        app(Library::class)->changed(auth()->id());

        return (new TagResource($tag))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(TagSaveRequest $request, Tag $tag)
    {
        $tag->update($request->validated());
        $tag->loadCount('tracks');

        app(Library::class)->changed(auth()->id());

        return new TagResource($tag);
    }

    public function destroy(TagDeleteRequest $request, Tag $tag)
    {
        DB::transaction(function () use ($tag) {
            PlaylistTrack::whereIn('track_id', $tag->tracks()->select('tracks.id'))
                ->whereIn('playlist_id', auth()->user()->playlists()->select('id'))
                ->update(['updated_at' => now()]);

            $tag->delete();
        });

        app(Library::class)->changed(auth()->id());

        return response()->noContent();
    }
}
