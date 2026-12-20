<?php

namespace App\Http\Controllers\My;

use App\Http\Requests\ImageUploadRequest;
use App\Models\Folder;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Services\CoverSearch;
use App\Services\Images;
use App\Services\Library;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

class CoversController
{
    public function __construct(
        private Images $images,
        private Library $library,
    ) {}

    public function storeTrack(ImageUploadRequest $request, PlaylistTrack $track)
    {
        $this->own($track->playlist->created_by);
        return $this->set($track, $request);
    }

    public function destroyTrack(PlaylistTrack $track)
    {
        $this->own($track->playlist->created_by);
        return $this->set($track, null);
    }

    public function storePlaylist(ImageUploadRequest $request, Playlist $playlist)
    {
        $this->ownEditable($playlist);
        return $this->set($playlist, $request);
    }

    public function destroyPlaylist(Playlist $playlist)
    {
        $this->ownEditable($playlist);
        return $this->set($playlist, null);
    }

    public function storeFolder(ImageUploadRequest $request, Folder $folder)
    {
        $this->own($folder->created_by);
        return $this->set($folder, $request);
    }

    public function destroyFolder(Folder $folder)
    {
        $this->own($folder->created_by);
        return $this->set($folder, null);
    }

    private function own(string $ownerId): void
    {
        abort_unless($ownerId === auth()->id(), Response::HTTP_NOT_FOUND);
    }

    private function ownEditable(Playlist $playlist): void
    {
        $this->own($playlist->created_by);

        if ($playlist->is_default) {
            throw new HttpResponseException(response()->json(
                ['message' => 'Плейлист по умолчанию нельзя менять'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            ));
        }
    }

    public function findTrack(PlaylistTrack $track, CoverSearch $search)
    {
        $this->own($track->playlist->created_by);

        $data = $search->find($track->author ?? '', $track->name ?? '');
        if (! $data) {
            return response()->json(['message' => 'Обложку не нашли'], Response::HTTP_NOT_FOUND);
        }

        return $this->apply($track, $this->images->fromBinary($data)->id);
    }

    private function set(Model $model, ?ImageUploadRequest $request)
    {
        $new = match (true) {
            $request === null => null,
            $request->filled('image_id') => $request->validated('image_id'),
            default => $this->images->fromUpload($request->file('image'))->id,
        };

        return $this->apply($model, $new);
    }

    private function apply(Model $model, ?string $new)
    {
        if ($model instanceof PlaylistTrack) {
            $rows = PlaylistTrack::where('track_id', $model->track_id)
                ->whereIn('playlist_id', auth()->user()->playlists()->select('id'));
            $old = (clone $rows)->pluck('cover_image_id')->all();
            $rows->update(['cover_image_id' => $new, 'cover_hidden' => $new === null]);
        } else {
            $old = [$model->cover_image_id];
            $model->update(['cover_image_id' => $new]);
        }

        $this->images->pruneUnused($old);
        $this->library->changed(auth()->id());

        return response()->json(['data' => ['cover_id' => $new]]);
    }
}
