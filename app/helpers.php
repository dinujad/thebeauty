<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('media')) {
    /** Resolve a stored image path (uploads/ or an absolute URL) to a public URL. */
    function media(?string $path, string $fallback = 'assets/img/placeholder.svg'): string
    {
        if (! $path) {
            return asset($fallback);
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        $webp=preg_replace('/\.(jpe?g|png)$/i','.webp','uploads/'.ltrim($path,'/')); return file_exists(public_path($webp))?asset($webp):asset('uploads/'.ltrim($path,'/'));
    }
}

if (! function_exists('money')) {
    function money($amount): string
    {
        $symbol = setting('currency_symbol', 'Rs');

        return $symbol.' '.number_format((float) $amount, 2);
    }
}

if (! function_exists('str_limit_words')) {
    function str_limit_words(?string $html, int $words = 30): string
    {
        return \Illuminate\Support\Str::words(trim(preg_replace('/\s+/', ' ', strip_tags((string) $html))), $words);
    }
}

if (! function_exists('seo')) {
    function seo(): \App\Support\Seo
    {
        return app(\App\Support\Seo::class);
    }
}

if (! function_exists('cart')) {
    function cart(): \App\Support\Cart
    {
        return app(\App\Support\Cart::class);
    }
}

if (! function_exists('wishlist')) {
    function wishlist(): \App\Support\Wishlist
    {
        return app(\App\Support\Wishlist::class);
    }
}
