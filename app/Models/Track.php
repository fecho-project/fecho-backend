<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

#[Fillable([
    'name',
    'author',
    'duration',
    'source_type',
    'source_id',
    'status',
    'source_url',
    'cover_image_id',
    'audio_file_id'
])]
class Track extends Model
{
    use HasUlids;

    const STATUS_PENDING = 'pending';
    const STATUS_READY = 'ready';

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

    public function audioFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'audio_file_id');
    }

    public function playlistTracks(): HasMany
    {
        return $this->hasMany(PlaylistTrack::class, 'track_id');
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY && $this->audio_file_id !== null;
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_track', 'track_id', 'tag_id');
    }
}
