<?php

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ImageService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    public function convertToWebp(UploadedFile $file, int $quality = 82): array
    {
        $image = $this->manager->read($file->getRealPath());

        $filename = Str::uuid() . '.webp';
        $encoded  = $image->toWebp($quality);

        return [
            'filename' => $filename,
            'content'  => (string) $encoded,
            'mimetype' => 'image/webp',
            'size'     => strlen((string) $encoded),
        ];
    }
}