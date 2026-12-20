<?php

namespace App\Http\Resources\My\Tracks;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'track_id'    => $this->track_id,
            'playlist_id' => $this->playlist_id,

            'name'        => $this->name,
            'author'      => $this->author,
            'note'        => $this->note,
            'note_is_lyrics' => (bool) $this->note_is_lyrics,

            'duration'    => $this->track->duration,

            'status'      => $this->track->status,
            'source_type' => $this->track->source_type,
            'source_id'   => $this->track->source_id,
            'source_url'  => $this->track->source_url,

            'cover_id'    => $this->cover_hidden ? null : ($this->cover_image_id ?? $this->track->cover_image_id),
            'own_cover'   => $this->cover_image_id !== null || $this->cover_hidden,

            'file'        => $this->track->audioFile ? [
                'format'      => $this->track->audioFile->format,
                'mime'        => $this->track->audioFile->mime,
                'size'        => $this->track->audioFile->size,
                'bitrate'     => $this->track->audioFile->bitrate,
                'sample_rate' => $this->track->audioFile->sample_rate,
                'channels'    => $this->track->audioFile->channels,
            ] : null,

            'position'    => (int) $this->position,

            'tag_ids'     => $this->track->relationLoaded('tags')
                ? $this->track->tags->pluck('id')
                : [],
            'created_at'  => $this->created_at,

            'updated_at'  => max($this->updated_at, $this->track->updated_at),
        ];
    }
}