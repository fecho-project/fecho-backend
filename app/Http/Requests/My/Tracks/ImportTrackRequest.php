<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use App\Services\World;
use Illuminate\Validation\Rule;

class ImportTrackRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'source'    => ['required', 'string', Rule::in(app(World::class)->sourceIds())],
            'source_id' => ['required', 'string', 'max:100'],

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
            'source'         => 'Источник',
            'source_id'      => 'Трек',
            'playlist_ids'   => 'Плейлисты',
            'playlist_ids.*' => 'Плейлист',
        ];
    }

    public function messages(): array
    {
        return [
            'source.in'             => 'Такого источника нет',
            'playlist_ids.required' => 'Выбери хотя бы один плейлист',
            'playlist_ids.min'      => 'Выбери хотя бы один плейлист',
        ];
    }
}
