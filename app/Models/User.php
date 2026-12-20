<?php

namespace App\Models;

use Auth;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

#[Fillable([
    'nickname',
    'login',
    'password',
    'is_admin',
    'avatar_image_id',
    'logo_text',
    'status',
])]
#[Hidden([
    'password',
    'remember_token'
])]
class User extends Authenticatable
{
    use HasUlids;
    const UPDATED_AT = null;
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (Auth::check()) {
                $model->created_by = Auth::id();
            }
        });

        static::updating(function (self $model) {
            if (Auth::check()) {
                $model->updated_by = Auth::id();
            }
        });
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class, 'created_by');
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class, 'created_by');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class, 'created_by');
    }
    public function tracks(): HasManyThrough
    {
        return $this->hasManyThrough(PlaylistTrack::class, Playlist::class, "created_by", "playlist_id");
    }
}
