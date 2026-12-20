<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class CreateTrackRequest extends BaseRequest
{
    private int $maxFileSizeKb;

    public function __construct() {
        $this->maxFileSizeKb = 204800;
    }

    public function rules(): array
    {
        return [
            'audio' => [
                'required',
                'file',
                'mimetypes:' . implode(",", [
                    "audio/mpeg",
                    "audio/mp4",
                    "audio/x-m4a",
                    "audio/flac",
                    "audio/x-flac",
                    "audio/ogg",
                    "audio/wav",
                    "audio/x-wav"
                ]),
                'max:' . $this->maxFileSizeKb,
            ],
            'name'  => ['nullable', 'string', 'max:100'],
            'author' => ['nullable', 'string', 'max:100'],

            'playlist_id' => [
                'nullable',
                'string',
                Rule::exists('playlists', 'id')->where('created_by', auth()->id()),
            ],
            'playlist_ids'   => ['nullable', 'array', 'max:50'],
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
            'audio'       => 'Аудио файл',
            'name'        => 'Название',
            'author'      => 'Автор',
            'playlist_id' => 'Плейлист',
            'playlist_ids' => 'Плейлисты',
            'playlist_ids.*' => 'Плейлист',
        ];
    }

    public function messages(): array
    {
        return [
            'audio.required'  => 'Файл не выбран',
            'audio.mimetypes' => 'Это не похоже на аудиофайл',
            'audio.max'       => 'Файл больше ' . $this->maxFileSizeKb . ' КБ',
        ];
    }
}