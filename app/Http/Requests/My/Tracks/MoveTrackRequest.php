<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use App\Models\PlaylistTrack;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MoveTrackRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $playlistTrack = $this->route('track');

        if ($playlistTrack->playlist->created_by !== auth()->id()) {
            $this->setAuthorizeResponseError(
                ['message' => 'Трек не найден'],
                Response::HTTP_NOT_FOUND
            );
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $playlistTrack = $this->route('track');

        return [
            'after_id' => [
                'present',
                'nullable',
                'ulid',
                Rule::notIn([$playlistTrack->id]),
                Rule::exists('playlist_tracks', 'id')->where('playlist_id', $playlistTrack->playlist_id),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'after_id' => 'Соседний трек',
        ];
    }
}
