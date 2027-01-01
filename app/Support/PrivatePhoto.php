<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Saves a photo outside the public folder. It is drawn again, which removes hidden data such as the place it was taken. */
class PrivatePhoto
{
    /** The pixel limit keeps a small file from unpacking into more memory than the server has. */
    public static function rules(): array
    {
        return ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192', function ($attribute, $value, $fail) {
            [$width, $height] = @getimagesize($value->getRealPath()) ?: [0, 0];
            if (! $width || $width * $height > 50_000_000) {
                $fail(__('यह फ़ोटो पढ़ी नहीं जा सकी। कृपया दूसरी फ़ोटो चुनें।'));
            }
        }];
    }

    public static function store(UploadedFile $file, string $folder): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()))
            ?: throw ValidationException::withMessages(['photo' => __('यह फ़ोटो पढ़ी नहीं जा सकी। कृपया दूसरी फ़ोटो चुनें।')]);

        // Phones note the rotation in the hidden data, so apply it before that data is gone.
        $turn = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($file->getRealPath())['Orientation'] ?? 0] ?? 0;
        $image = $turn ? imagerotate($image, $turn, 0) : $image;

        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, 1200 / max($width, $height));
        $canvas = imagecreatetruecolor(max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale)));
        imagefill($canvas, 0, 0, 0xFFFFFF);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);
        ob_start();
        imagejpeg($canvas, null, 85);
        $path = "$folder/".Str::random(40).'.jpg';
        Storage::disk('local')->put($path, ob_get_clean());

        return $path;
    }
}
