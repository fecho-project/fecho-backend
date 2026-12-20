<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

#[Fillable([
    'name',
    'is_default',
    'folder_id',
    'cover_image_id',
    'is_public',
])]
class Playlist extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_public'  => 'boolean',
        ];
    }

    public function isVisibleTo(string $userId): bool
    {
        return $this->created_by === $userId
            || ($this->is_public && Subscription::follows($userId, $this->created_by));
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (Auth::check()) {
                $model->created_by = Auth::id();
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function scopeWithTracksCount(Builder $query): Builder
    {
        return $query->withCount('playlistTracks as tracks_count');
    }

    public function playlistTracks(): HasMany
    {
        return $this->hasMany(PlaylistTrack::class);
    }
}
