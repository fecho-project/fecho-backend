<?php

namespace App\Http\Requests\My\Tag;

use Illuminate\Validation\Rule;

class TagSaveRequest extends OwnTagRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:1',
                'max:50',
                Rule::unique('tags', 'name')
                    ->where('created_by', auth()->id())
                    ->ignore($this->route('tag')),
            ],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'  => 'Название',
            'color' => 'Цвет',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Такой тег уже есть',
            'color.regex' => 'Цвет должен быть в виде #rrggbb',
        ];
    }
}
