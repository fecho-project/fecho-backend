<?php

namespace App\Http\Requests\My\Playlist;

use Illuminate\Validation\Rule;

class PlaylistSaveRequest extends OwnPlaylistRequest
{
    public function rules(): array
    {
        $isCreate = $this->isMethod('POST');

        return [
            'name' => [$isCreate ? 'required' : 'sometimes', 'string', 'min:1', 'max:50'],

            'is_public' => ['sometimes', 'boolean'],

            'folder_id' => [
                'sometimes',
                'nullable',
                'ulid',
                Rule::exists('folders', 'id')->where('created_by', auth()->id()),
            ],
        ];
    }

    protected function allowedOnDefault(): bool
    {
        return $this->keys() === ['is_public'];
    }

    public function attributes(): array
    {
        return [
            'name'      => 'Название',
            'folder_id' => 'Папка',
        ];
    }
}
