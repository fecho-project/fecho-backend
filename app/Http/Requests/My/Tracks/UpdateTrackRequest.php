<?php

namespace App\Http\Requests\My\Tracks;

use App\Http\Requests\BaseRequest;

class UpdateTrackRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return $this->route('track')
            ->playlist
            ->created_by === auth()->id();
    }

    public function rules(): array
    {
        return [
            'name'  => ['nullable', 'string', 'max:100'],
            'author' => ['nullable', 'string', 'max:100'],
            'note'   => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Название',
            'author' => 'Автор',
            'note' => 'Заметка',
        ];
    }
}