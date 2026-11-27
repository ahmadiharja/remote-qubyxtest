<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class FirmwareStorage
{
    public const EXTENSIONS = ['bin', 'hex', 'fw', 'zip', 'pkg', 'rom', 'img'];

    public static function directory(string $model): string
    {
        abort_unless(preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $model), 404);
        return storage_path('app/private/firmware/'.$model);
    }

    public static function path(string $model, string $filename): ?string
    {
        if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]*\z/', $filename)
            || !in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
            return null;
        }
        $directory = realpath(self::directory($model));
        $path = $directory ? realpath($directory.DIRECTORY_SEPARATOR.$filename) : false;
        return $path && is_file($path) && str_starts_with($path, $directory.DIRECTORY_SEPARATOR) ? $path : null;
    }

    public static function latest(string $model): ?string
    {
        $files = array_filter(glob(self::directory($model).'/*') ?: [], fn ($file) => self::path($model, basename($file)) !== null);
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a) ?: strcmp($b, $a));
        return $files ? basename($files[0]) : null;
    }

    public static function store(UploadedFile $file, string $model): string
    {
        self::validate($file);
        $extension = strtolower($file->getClientOriginalExtension());
        abort_unless(in_array($extension, self::EXTENSIONS, true), 422);
        $directory = self::directory($model);
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $filename = now()->format('Ymd-His').'_'.Str::uuid().'.'.$extension;
        $file->move($directory, $filename);
        return $filename;
    }

    public static function validate(UploadedFile $file): void
    {
        \Illuminate\Support\Facades\Validator::make(['firmware_package' => $file], [
            'firmware_package' => 'required|file|max:65536|extensions:bin,hex,fw,zip,pkg,rom,img',
        ])->validate();
        $reject = static function (): never {
            throw \Illuminate\Validation\ValidationException::withMessages(['firmware_package' =>
                'Use a firmware binary or a ZIP containing firmware and documentation only. Scripts, executable files and nested archives are not allowed.']);
        };
        if (SafeUploads::unsafeFilename($file->getClientOriginalName())) $reject();
        $prefix = file_get_contents($file->getRealPath(), false, null, 0, 65536);
        if (self::scriptContent($prefix)) $reject();
        $isZip = str_starts_with($prefix, "PK\x03\x04") || str_starts_with($prefix, "PK\x05\x06");
        if (strtolower($file->getClientOriginalExtension()) === 'zip' && !$isZip) $reject();
        if (!$isZip) return;
        $zip = new \ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) $reject();
        try {
            if ($zip->numFiles < 1 || $zip->numFiles > 256) $reject();
            $total = 0; $names = [];
            $allowed = ['bin','hex','fw','pkg','rom','img','txt','pdf','json','xml','ini','cfg','md','sha256','sha512','md5'];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i); $name = $st['name'];
                $canonical = strtolower($name);
                if (isset($names[$canonical]) || str_starts_with($name, '/') || str_contains($name, '..')
                    || preg_match('/[\x00-\x1f:\\\\]/', $name) || SafeUploads::unsafeFilename(basename($name))) $reject();
                $names[$canonical] = true;
                $zip->getExternalAttributesIndex($i, $opsys, $attributes);
                if (($attributes >> 16 & 0170000) === 0120000 || ($st['encryption_method'] ?? 0) !== 0) $reject();
                if (str_ends_with($name, '/')) continue;
                $total += $st['size'];
                if ($total > 128 * 1024 * 1024 || $st['size'] > 64 * 1024 * 1024
                    || !in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $allowed, true)) $reject();
                $head = $zip->getFromIndex($i, 65536);
                if ($head === false || self::scriptContent($head) || str_starts_with($head, "PK\x03\x04")) $reject();
            }
        } finally { $zip->close(); }
    }

    private static function scriptContent(string $bytes): bool
    {
        return (bool) preg_match('/<\?(?:php|=)|<\s*(?:script|html|!doctype\s+html)\b/i', $bytes)
            || str_starts_with($bytes, 'MZ') || str_starts_with($bytes, "\x7fELF") || str_starts_with($bytes, '#!');
    }
}
