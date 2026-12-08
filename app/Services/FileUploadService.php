<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores confidential uploads on the private disk (storage/app/private), never in public/.
 * Files are renamed to random names; the original name is kept only in the database.
 */
class FileUploadService
{
    public const DOC_MIMES = 'pdf,jpg,jpeg,png';

    public const IMAGE_MIMES = 'jpg,jpeg,png';

    public static function maxKb(): int
    {
        return (int) config('campussetu.upload_max_kb', 5120);
    }

    public static function docRule(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:'.self::DOC_MIMES, 'mimetypes:application/pdf,image/jpeg,image/png', 'max:'.self::maxKb()];
    }

    public static function imageRule(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'image', 'mimes:'.self::IMAGE_MIMES, 'max:2048'];
    }

    /** @return array{path:string,original_name:string,mime_type:string,file_size:int} */
    public function storePrivate(UploadedFile $file, string $folder): array
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $name = Str::random(40).'.'.$ext;
        $path = $file->storeAs($folder, $name, 'local');

        return [
            'path' => $path,
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 200),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
        ];
    }

    /** Public images such as college / trust logos (stored under public/uploads). */
    public function storePublicImage(UploadedFile $file, string $folder): string
    {
        $dir = public_path('uploads/'.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = Str::random(32).'.'.strtolower($file->guessExtension() ?: 'png');
        $file->move($dir, $name);

        return 'uploads/'.$folder.'/'.$name;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
