<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Stores uploads in public/uploads (works on cPanel without storage:link). */
class Uploader
{
    public static function store(?UploadedFile $file, string $folder = 'products', ?string $nameHint = null): ?string
    {
        if (! $file || ! $file->isValid()) return null;
        $dir = public_path('uploads/'.$folder.'/'.date('Y/m'));
        if (! is_dir($dir)) mkdir($dir, 0755, true);
        $base = Str::slug($nameHint ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $name = Str::limit($base, 60, '').'-'.Str::lower(Str::random(5)).'.'.$ext;
        $file->move($dir, $name);

        return $folder.'/'.date('Y/m').'/'.$name;
    }

    public static function delete(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http')) return;
        $full = public_path('uploads/'.$path);
        if (is_file($full)) @unlink($full);
    }
}
