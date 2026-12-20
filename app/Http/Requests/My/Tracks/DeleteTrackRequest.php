<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use App\Models\PlaylistTrack;

class DeleteTrackRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['array', 'min:1'],
            'ids.*' => ['string', function ($attribute, $value, $fail) {
                $exists = PlaylistTrack::where('id', $value)
                    ->whereHas('playlist', function ($query) {
                        $query->where('created_by', auth()->id());
                    })->exists();

                if (!$exists) {
                    $fail("Трек с ID {$value} не найден в ваших плейлистах.");
                }
            }]
        ];
    }

    public function attributes(): array
    {
        return [
            'ids' => 'Треки',
            'ids.*' => 'Трек',
        ];
    }
}