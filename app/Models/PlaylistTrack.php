<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'playlist_id',
    'track_id',
    'name',
    'author',
    'note',
    'note_is_lyrics',
    'cover_image_id',
    'cover_hidden',
    'position',
])]
class PlaylistTrack extends Model
{
    use HasUlids;

    public const GAP = 65536;

    protected static function booted(): void
    {
        static::creating(function (self $row) {
            if ($row->position === null) {
                $row->position = self::topPositions($row->playlist_id)[0];
            }
        });
    }

    public static function topPositions(string $playlistId, int $count = 1): array
    {
        $min = self::where('playlist_id', $playlistId)->min('position');
        $start = ($min === null ? 0 : (int) $min) - self::GAP * $count;

        return array_map(fn (int $i) => $start + self::GAP * $i, range(0, $count - 1));
    }

    public static function renumber(string $playlistId): void
    {
        DB::update('
            update playlist_tracks p
            set position = sub.rn * ?, updated_at = now()
            from (
                select id, row_number() over (order by position, created_at desc, id desc) as rn
                from playlist_tracks
                where playlist_id = ?
            ) sub
            where p.id = sub.id
        ', [self::GAP, $playlistId]);
    }

    public function moveAfter(?string $afterId): void
    {
        DB::transaction(function () use ($afterId) {
            DB::table('playlists')->where('id', $this->playlist_id)->lockForUpdate()->first();

            $position = $this->positionAfter($afterId);

            if ($position === null) {
                self::renumber($this->playlist_id);
                $position = $this->positionAfter($afterId);
            }

            $this->position = $position;
            $this->save();
        });
    }

    private function positionAfter(?string $afterId): ?int
    {
        $others = self::where('playlist_id', $this->playlist_id)->whereKeyNot($this->id);

        if ($afterId === null) {
            $first = (clone $others)->min('position');
            return $first === null ? 0 : (int) $first - self::GAP;
        }

        $above = (int) self::whereKey($afterId)->value('position');
        $below = (clone $others)->where('position', '>', $above)->min('position');

        if ($below === null) {
            return $above + self::GAP;
        }

        $below = (int) $below;

        return $below - $above >= 2 ? intdiv($above + $below, 2) : null;
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'playlist_id');
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class, 'track_id');
    }

    public function scopeBySearch($query, ?string $search)
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('playlist_tracks.name', 'ilike', "%{$search}%")
                ->orWhere('playlist_tracks.author', 'ilike', "%{$search}%");
        });
    }
}
