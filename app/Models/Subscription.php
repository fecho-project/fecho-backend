<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'subscriber_id',
    'target_id',
    'accepted_at',
])]
class Subscription extends Model
{
    use HasUlids;
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    public static function follows(string $subscriberId, string $targetId): bool
    {
        return static::where('subscriber_id', $subscriberId)
            ->where('target_id', $targetId)
            ->whereNotNull('accepted_at')
            ->exists();
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subscriber_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
