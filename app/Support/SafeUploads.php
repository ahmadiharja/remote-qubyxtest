<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SafeUploads
{
    public static function unsafeFilename(string $name): bool
    {
        return strpbrk($name, ":/\\") !== false || (bool) preg_match('/[\x00-\x1f]/', $name)
            || (bool) preg_match('/(?:^|\.)(?:php\d*|phtml|pht|phar|asp|aspx|jsp|cgi|pl|py|sh|bat|cmd|ps1|exe|dll|com|scr|msi|htaccess|user\.ini)(?:\.|$)/i', $name);
    }

    public static function image(UploadedFile $file, string $directory, string $field): string
    {
        if (self::unsafeFilename($file->getClientOriginalName())) {
            throw ValidationException::withMessages([$field => 'This file type is not allowed.']);
        }
        Validator::make([$field => $file], [$field => [
            'required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'extensions:jpg,jpeg,png,gif,webp',
            'max:5120', 'dimensions:max_width=4096,max_height=4096',
        ]])->validate();

        $size = @getimagesize($file->getRealPath());
        $limit = ini_parse_quantity(ini_get('memory_limit'));
        // Budget decoded pixels and GD working buffers before allocating the image.
        if (!$size || ($limit > 0 && memory_get_usage(true) + $size[0] * $size[1] * 8 + 16 * 1024 * 1024 > $limit)) {
            throw ValidationException::withMessages([$field => 'The image is too large to process. Use a smaller image.']);
        }

        // Re-encode pixels; never keep the client extension or embedded metadata.
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (!$image) {
            throw ValidationException::withMessages([$field => 'The image could not be decoded.']);
        }
        $path = trim($directory, '/').'/'.Str::uuid().'.png';
        if (!is_dir(public_path($directory))) {
            mkdir(public_path($directory), 0755, true);
        }
        imagesavealpha($image, true);
        try {
            if (!imagepng($image, public_path($path))) {
                throw new \RuntimeException('Could not save image.');
            }
        } finally {
            imagedestroy($image);
        }
        return $path;
    }

    public static function removeProfileImage(?string $path): void
    {
        $root = realpath(public_path('assets/images/profile-images'));
        $file = $path ? realpath(public_path($path)) : false;
        if ($root && $file && is_file($file) && str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
            unlink($file);
        }
    }
}
