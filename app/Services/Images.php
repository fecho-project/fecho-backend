<?php

namespace App\Services;

use App\Models\Image;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Images
{
    const REFERENCES = [
        'users'           => 'avatar_image_id',
        'playlists'       => 'cover_image_id',
        'folders'         => 'cover_image_id',
        'tracks'          => 'cover_image_id',
        'playlist_tracks' => 'cover_image_id',
    ];

    public function fromUpload(UploadedFile $file): Image
    {
        return $this->fromBinary(file_get_contents($file->getRealPath()));
    }

    public function fromBinary(string $data): Image
    {
        $hash = hash('sha256', $data);
        if ($same = $this->existing($hash)) {
            return $same;
        }

        $source = @imagecreatefromstring($data);
        if (! $source instanceof GdImage) {
            throw new RuntimeException('Это не картинка');
        }

        $width  = imagesx($source);
        $height = imagesy($source);

        try {
            $image = Image::create(['width' => min($width, 65535), 'height' => min($height, 65535), 'hash' => $hash]);
        } catch (UniqueConstraintViolationException) {
            imagedestroy($source);
            return $this->existing($hash) ?? throw new RuntimeException('Картинка не сохранилась');
        }

        try {
            $side = min($width, $height);
            $x = intdiv($width - $side, 2);
            $y = intdiv($height - $side, 2);

            foreach (Image::SIZES as $size) {
                $target = min($size, $side);
                $square = imagecreatetruecolor($target, $target);
                imagecopyresampled($square, $source, 0, 0, $x, $y, $target, $target, $side, $side);

                ob_start();
                imagewebp($square, null, 88);
                if (! Storage::disk('images')->put("{$image->id}/{$size}.webp", ob_get_clean())) {
                    throw new \RuntimeException("Не удалось сохранить картинку {$image->id}");
                }
                imagedestroy($square);
            }
        } catch (\Throwable $e) {
            $this->delete([$image->id]);
            throw $e;
        } finally {
            imagedestroy($source);
        }

        return $image;
    }

    private function existing(string $hash): ?Image
    {
        $image = Image::where('hash', $hash)->first();
        if ($image && Storage::disk('images')->exists("{$image->id}/" . Image::BASE_SIZE . '.webp')) {
            return $image;
        }

        return null;
    }

    public function side(?string $data): int
    {
        if (! $data) {
            return 0;
        }
        $size = @getimagesizefromstring($data);

        return $size ? min($size[0], $size[1]) : 0;
    }

    public function path(Image $image, int $size): string
    {
        $disk = Storage::disk('images');
        $file = "{$image->id}/{$size}.webp";

        return $disk->path($disk->exists($file) ? $file : "{$image->id}/" . Image::BASE_SIZE . '.webp');
    }

    public function pruneUnused(?array $ids = null): int
    {
        if ($ids !== null) {
            $ids = array_values(array_filter($ids));
            if (! $ids) {
                return 0;
            }
        }

        $query = Image::query()->when($ids !== null, fn ($q) => $q->whereIn('id', $ids));

        foreach (self::REFERENCES as $table => $column) {
            $query->whereNotExists(fn ($q) => $q
                ->from($table)
                ->whereColumn("{$table}.{$column}", 'images.id'));
        }

        $unused = $query->pluck('id')->all();
        $this->delete($unused);

        return count($unused);
    }

    private function delete(array $ids): void
    {
        if (! $ids) {
            return;
        }

        DB::table('images')->whereIn('id', $ids)->delete();
        foreach ($ids as $id) {
            Storage::disk('images')->deleteDirectory($id);
        }
    }
}
