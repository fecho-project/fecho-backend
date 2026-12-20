<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use App\Models\PlaylistTrack;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class TrackTagsRequest extends BaseRequest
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
        return [
            'tag_ids'   => ['present', 'array', 'max:50'],
            'tag_ids.*' => [
                'ulid',
                'distinct',
                Rule::exists('tags', 'id')->where('created_by', auth()->id()),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'tag_ids'   => 'Теги',
            'tag_ids.*' => 'Тег',
        ];
    }
}
