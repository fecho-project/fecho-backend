<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Services\Images;
use Illuminate\Http\Response;

class ImagesController
{
    public function show(Image $image, int $size, Images $images)
    {
        abort_unless(in_array($size, Image::SIZES, true), Response::HTTP_NOT_FOUND);

        $path = $images->path($image, $size);
        abort_unless(is_file($path), Response::HTTP_NOT_FOUND);

        return response()->file($path, [
            'Content-Type'  => 'image/webp',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
