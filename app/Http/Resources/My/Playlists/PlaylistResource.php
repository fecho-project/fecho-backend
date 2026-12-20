<?php

namespace App\Http\Resources\My\Playlists;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlaylistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'is_default'   => $this->is_default,
            'is_public'    => (bool) $this->is_public,
            'folder_id'    => $this->folder_id,
            'cover_id'     => $this->cover_image_id,
            'tracks_count' => $this->tracks_count ?? 0,
            'created_at'   => $this->created_at,
            'updated_at'   => $this->updated_at,
        ];
    }
}
