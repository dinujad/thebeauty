<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $guarded = ['id'];

    public static function normalize(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: $path;

        return '/'.trim($path, '/');
    }

    /** Record an automatic 301 when a slug changes, and avoid redirect chains. */
    public static function track(string $oldUrl, string $newUrl): void
    {
        $from = static::normalize($oldUrl);
        $to = static::normalize($newUrl);
        if ($from === $to) return;
        static::where('to_path', $from)->update(['to_path' => $to]);
        static::where('from_path', $to)->delete();
        static::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301]);
    }
}
