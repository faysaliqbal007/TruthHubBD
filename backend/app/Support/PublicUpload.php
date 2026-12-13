<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores images inside the public web root.
 *
 * The file extension always comes from the inspected image content, never from the
 * client's file name: otherwise a valid image named "photo.php" would become runnable
 * code. SVG is refused because it can carry scripts when opened directly.
 */
class PublicUpload
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
    ];

    /** @return string Public URL path, for example /uploads/avatars/1700000000_abc.jpg */
    public static function image(UploadedFile $file, string $folder, string $field = 'image'): string
    {
        return self::contents((string) file_get_contents($file->getRealPath()), $folder, $field);
    }

    public static function contents(string $contents, string $folder, string $field = 'image'): string
    {
        $extension = self::extension($contents, $field);
        $directory = public_path('uploads'.DIRECTORY_SEPARATOR.$folder);
        if (!is_dir($directory)) @mkdir($directory, 0775, true);

        $name = time().'_'.Str::random(12).'.'.$extension;
        $path = $directory.DIRECTORY_SEPARATOR.$name;
        if (@file_put_contents($path, $contents) === false) {
            throw new \RuntimeException('The image could not be saved. Check that public/uploads is writable.');
        }
        @chmod($path, 0664);

        return '/uploads/'.$folder.'/'.$name;
    }

    public static function extension(string $contents, string $field = 'image'): string
    {
        $mime = @getimagesizefromstring($contents)['mime'] ?? null;
        if (!isset(self::EXTENSIONS[$mime])) {
            throw ValidationException::withMessages([$field => 'Upload a valid image file (JPG, PNG, WebP, GIF, AVIF or BMP).']);
        }

        return self::EXTENSIONS[$mime];
    }
}
