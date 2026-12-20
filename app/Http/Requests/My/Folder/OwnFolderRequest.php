<?php

namespace App\Http\Requests\My\Folder;

use App\Http\Requests\BaseRequest;
use App\Models\Folder;
use Illuminate\Http\Response;

abstract class OwnFolderRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $folder = $this->route('folder');

        if ($folder === null) {
            return true;
        }

        if ($folder->created_by !== auth()->id()) {
            $this->setAuthorizeResponseError(
                ['message' => 'Папка не найдена'],
                Response::HTTP_NOT_FOUND
            );
            return false;
        }

        return true;
    }
}
