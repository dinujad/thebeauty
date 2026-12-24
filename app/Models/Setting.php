<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['key', 'value'];

    protected static ?array $loaded = null;

    public static function all_cached(): array
    {
        if (static::$loaded === null) {
            try {
                static::$loaded = Cache::rememberForever('settings', fn () => Schema::hasTable('settings')
                    ? static::query()->pluck('value', 'key')->all() : []);
            } catch (\Throwable $e) {
                static::$loaded = [];
            }
        }

        return static::$loaded;
    }

    public static function get(string $key, $default = null)
    {
        $v = static::all_cached()[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => is_array($v) ? json_encode($v) : $v]);
        }
        Cache::forget('settings');
        static::$loaded = null;
    }
}
