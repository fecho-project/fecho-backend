<?php

namespace App\Http\Controllers\My;

use App\Services\Images;
use App\Services\Library;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\My\Folder\FolderDeleteRequest;
use App\Http\Requests\My\Folder\FolderSaveRequest;
use App\Http\Resources\My\Folders\FolderResource;
use App\Models\Folder;
use Illuminate\Http\Response;

class FoldersController
{
    public function index()
    {
        $folders = auth()->user()->folders()
            ->withCount('playlists')
            ->orderBy('name')
            ->get();

        return FolderResource::collection($folders);
    }

    public function store(FolderSaveRequest $request)
    {
        $folder = Folder::create($request->validated());
        $folder->playlists_count = 0;

        app(Library::class)->changed(auth()->id());

        return (new FolderResource($folder))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(FolderSaveRequest $request, Folder $folder)
    {
        $folder->update($request->validated());
        $folder->loadCount('playlists');

        app(Library::class)->changed(auth()->id());

        return new FolderResource($folder);
    }

    public function destroy(FolderDeleteRequest $request, Folder $folder)
    {
        DB::transaction(function () use ($folder) {
            $folder->playlists()->update(['folder_id' => null]);
            $folder->delete();
        });

        app(Images::class)->pruneUnused([$folder->cover_image_id]);

        app(Library::class)->changed(auth()->id());

        return response()->noContent();
    }
}
