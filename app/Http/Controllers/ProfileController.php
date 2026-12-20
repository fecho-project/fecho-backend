<?php

namespace App\Http\Controllers;

use App\Http\Resources\Profile\ProfileResource;
use App\Http\Requests\Profile\ProfileRequest;
use Illuminate\Http\Response;
use Hash;
use App\Events\ProfileChanged;
use App\Http\Requests\ImageUploadRequest;
use App\Services\Images;

class ProfileController
{
    public function show() {
        return new ProfileResource(auth()->user());
    }

    public function update(ProfileRequest $request)
    {
        $validated = $request->validated();

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        foreach (['logo_text', 'nickname', 'status'] as $key) {
            if (array_key_exists($key, $validated)) {
                $validated[$key] = trim((string) $validated[$key]) ?: null;
            }
        }

        auth()->user()->update($validated);
        event(new ProfileChanged(auth()->id()));

        return response()->json(["message" => "Профиль изменен"], Response::HTTP_OK);
    }

    public function avatar(ImageUploadRequest $request, Images $images)
    {
        return $this->setAvatar($images, $images->fromUpload($request->file('image'))->id);
    }

    public function destroyAvatar(Images $images)
    {
        return $this->setAvatar($images, null);
    }

    private function setAvatar(Images $images, ?string $imageId)
    {
        $user = auth()->user();
        $old = $user->avatar_image_id;

        $user->update(['avatar_image_id' => $imageId]);
        $images->pruneUnused([$old]);
        event(new ProfileChanged($user->id));

        return response()->json(['data' => ['avatar_id' => $imageId]]);
    }
}