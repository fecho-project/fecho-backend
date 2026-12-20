<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class CopyTracksRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'ids'   => ['required', 'array', 'min:1', 'max:50000'],
            'ids.*' => ['string'],

            'playlist_ids'   => ['required', 'array', 'min:1', 'max:50'],
            'playlist_ids.*' => [
                'string',
                'distinct',
                Rule::exists('playlists', 'id')->where('created_by', auth()->id()),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'ids'            => 'Треки',
            'playlist_ids'   => 'Плейлисты',
            'playlist_ids.*' => 'Плейлист',
        ];
    }

    public function messages(): array
    {
        return [
            'playlist_ids.required' => 'Выбери хотя бы один плейлист',
            'playlist_ids.min'      => 'Выбери хотя бы один плейлист',
        ];
    }
}
