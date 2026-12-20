<?php

namespace App\Http\Controllers\My;

use App\Http\Requests\My\SyncRequest;
use App\Http\Resources\My\Folders\FolderResource;
use App\Http\Resources\My\Playlists\PlaylistResource;
use App\Http\Resources\My\Tags\TagResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SyncController
{
    const OVERLAP_SECONDS = 5;

    const DELETIONS_KEEP_DAYS = 60;

    const DELETED_KEYS = [
        'playlist_track' => 'tracks',
        'playlist'       => 'playlists',
        'folder'         => 'folders',
        'tag'            => 'tags',
    ];

    public function __invoke(SyncRequest $request)
    {
        $user = auth()->user();
        $now  = now();

        $since = $request->validated('since')
            ? Carbon::parse($request->validated('since'))->setTimezone(config('app.timezone'))
            : null;
        $full  = $since === null || $since->lt($now->copy()->subDays(self::DELETIONS_KEEP_DAYS));
        if ($full) {
            $since = null;
        }

        $changed = fn ($q, string $column = 'updated_at') => $q->when(
            $since,
            fn ($q) => $q->where($column, '>', $since),
        );

        $playlists = $changed($user->playlists()->withTracksCount())->get();
        $folders   = $changed($user->folders()->withCount('playlists'))->get();
        $tags      = $changed($user->tags()->withCount('tracks'))->get();

        $body = json_encode([
            'cursor'    => $now->copy()->subSeconds(self::OVERLAP_SECONDS)->toISOString(),
            'full'      => $full,
            'tracks'    => $this->tracks($user->id, $since),
            'playlists' => PlaylistResource::collection($playlists)->resolve(),
            'folders'   => FolderResource::collection($folders)->resolve(),
            'tags'      => TagResource::collection($tags)->resolve(),
            'deleted'   => $full ? null : $this->deleted($user->id, $since),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (str_contains((string) $request->header('Accept-Encoding'), 'gzip')) {
            return response(gzencode($body, 5), 200, [
                'Content-Type'     => 'application/json',
                'Content-Encoding' => 'gzip',
                'Vary'             => 'Accept-Encoding',
            ]);
        }

        return response($body, 200, ['Content-Type' => 'application/json']);
    }

    public function tracks(string $userId, ?Carbon $since, ?string $playlistId = null, bool $withTags = true): array
    {
        $tz  = config('app.timezone');
        $iso = fn (string $column) => "to_char(({$column} AT TIME ZONE '{$tz}') AT TIME ZONE 'UTC', "
            . '\'YYYY-MM-DD"T"HH24:MI:SS.US"Z"\')';

        $rows = DB::table('playlist_tracks as pt')
            ->join('playlists as p', 'p.id', '=', 'pt.playlist_id')
            ->join('tracks as t', 't.id', '=', 'pt.track_id')
            ->leftJoin('files as f', 'f.id', '=', 't.audio_file_id')
            ->where('p.created_by', $userId)
            ->when($playlistId, fn ($q) => $q->where('p.id', $playlistId))
            ->when($since, fn ($q) => $q->where(fn ($q) => $q
                ->where('pt.updated_at', '>', $since)
                ->orWhere('t.updated_at', '>', $since)
            ))
            ->orderBy('pt.created_at')
            ->selectRaw("
                pt.id, pt.track_id, pt.playlist_id, pt.name, pt.author, pt.note, pt.note_is_lyrics, pt.position,
                t.duration, t.status, t.source_type, t.source_id, t.source_url,
                case when pt.cover_hidden then null else coalesce(pt.cover_image_id, t.cover_image_id) end as cover_id,
                (pt.cover_image_id is not null or pt.cover_hidden) as own_cover,
                f.id as file_id, f.format, f.mime, f.size, f.bitrate, f.sample_rate, f.channels,
                {$iso('pt.created_at')} as created_at,
                {$iso('greatest(pt.updated_at, t.updated_at)')} as updated_at
            ")
            ->get();

        $tagsByTrack = [];
        if ($withTags) DB::table('tag_track as tt')
            ->join('tags as g', 'g.id', '=', 'tt.tag_id')
            ->where('g.created_by', $userId)
            ->when($since, fn ($q) => $q->whereIn('tt.track_id', $rows->pluck('track_id')->unique()->all()))
            ->get(['tt.track_id', 'tt.tag_id'])
            ->each(function ($link) use (&$tagsByTrack) {
                $tagsByTrack[$link->track_id][] = $link->tag_id;
            });

        return $rows->map(fn ($r) => [
            'id'          => $r->id,
            'track_id'    => $r->track_id,
            'playlist_id' => $r->playlist_id,
            'name'        => $r->name,
            'author'      => $r->author,
            'note'        => $withTags ? $r->note : null,
            'note_is_lyrics' => $withTags && (bool) $r->note_is_lyrics,
            'duration'    => (int) $r->duration,
            'status'      => $r->status,
            'source_type' => $r->source_type,
            'source_id'   => $r->source_id,
            'source_url'  => $r->source_url,
            'cover_id'    => $r->cover_id,
            'own_cover'   => (bool) $r->own_cover,
            'file'        => $r->file_id ? [
                'format'      => $r->format,
                'mime'        => $r->mime,
                'size'        => (int) $r->size,
                'bitrate'     => $r->bitrate === null ? null : (int) $r->bitrate,
                'sample_rate' => $r->sample_rate === null ? null : (int) $r->sample_rate,
                'channels'    => $r->channels === null ? null : (int) $r->channels,
            ] : null,
            'position'    => (int) $r->position,
            'tag_ids'     => $tagsByTrack[$r->track_id] ?? [],
            'created_at'  => $r->created_at,
            'updated_at'  => $r->updated_at,
        ])->all();
    }

    private function deleted(string $userId, Carbon $since): array
    {
        $deletions = DB::table('deletions')->where('deleted_at', '>', $since);

        $playlistIds = DB::table('playlists')->where('created_by', $userId)->pluck('id')
            ->merge((clone $deletions)->where('entity', 'playlist')->where('owner_id', $userId)->pluck('entity_id'));

        $rows = (clone $deletions)
            ->where(fn ($q) => $q
                ->where('owner_id', $userId)
                ->orWhere(fn ($q) => $q->where('entity', 'playlist_track')->whereIn('owner_id', $playlistIds))
            )
            ->get(['entity', 'entity_id']);

        $result = array_fill_keys(array_values(self::DELETED_KEYS), []);
        foreach ($rows as $row) {
            $result[self::DELETED_KEYS[$row->entity]][] = $row->entity_id;
        }

        return array_map(fn ($ids) => array_values(array_unique($ids)), $result);
    }
}
