<?php

namespace App\Http\Requests\My\Playlist;

use App\Http\Requests\BaseRequest;
use App\Models\Playlist;
use Illuminate\Http\Response;

abstract class OwnPlaylistRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $playlist = $this->route('playlist');

        if ($playlist === null) {
            return true;
        }

        if ($playlist->created_by !== auth()->id()) {
            $this->setAuthorizeResponseError(
                ['message' => 'Плейлист не найден'],
                Response::HTTP_NOT_FOUND
            );
            return false;
        }

        if ($playlist->is_default && ! $this->allowedOnDefault()) {
            $this->setAuthorizeResponseError(
                ['message' => 'Плейлист по умолчанию нельзя менять'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
            return false;
        }

        return true;
    }

    protected function allowedOnDefault(): bool
    {
        return false;
    }
}
