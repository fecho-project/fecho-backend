<?php

namespace App\Http\Controllers;

use App\Http\Requests\World\WorldSearchRequest;
use App\Services\World;
use Illuminate\Http\Request;

class WorldController
{
    public function sources(World $world)
    {
        return response()->json(['data' => $world->sources()]);
    }

    public function search(WorldSearchRequest $request, World $world, string $source)
    {
        $items = $world->search($source, $request->validated('q'));

        $ids = array_column($items, 'id');
        $mine = auth()->user()->tracks()
            ->join('tracks', 'tracks.id', '=', 'playlist_tracks.track_id')
            ->where('tracks.source_type', $source)
            ->whereIn('tracks.source_id', $ids)
            ->pluck('tracks.source_id')
            ->flip();

        $data = array_map(fn (array $item) => [
            ...$item,
            'in_library' => $mine->has($item['id']),
        ], $items);

        return response()->json(['data' => $data]);
    }

    public function stream(Request $request, World $world, string $source, string $sourceId)
    {
        return $world->stream($source, $sourceId, $request);
    }
}
