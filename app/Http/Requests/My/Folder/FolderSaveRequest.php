<?php

namespace App\Http\Requests\My\Folder;

class FolderSaveRequest extends OwnFolderRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Название',
        ];
    }
}
