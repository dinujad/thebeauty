<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Page;
use App\Support\Cart;
use App\Support\Seo;
use App\Support\Wishlist;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Seo::class);
        $this->app->singleton(Cart::class);
        $this->app->singleton(Wishlist::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
        if (app()->environment('production')) { URL::forceRootUrl('https://thebeauty.lk'); URL::forceScheme('https'); }

        // Cache stores plain arrays only (Laravel refuses to unserialize objects); rebuild light objects here.
        View::composer('layouts.app', function ($view) {
            $toArray = function ($c) use (&$toArray) {
                return ['name' => $c->name, 'url' => $c->url, 'image_url' => $c->image_url,
                    'children' => $c->children->map($toArray)->values()->all()];
            };
            $toObject = function (array $c) use (&$toObject) {
                return (object) ['name' => $c['name'], 'url' => $c['url'], 'image_url' => $c['image_url'],
                    'children' => collect($c['children'])->map($toObject)];
            };
            $menu = Cache::remember('menu_categories_v2', 600, fn () => Category::with(['children' => fn ($q) => $q->where('is_active', true)->where('show_in_menu', true)->with(['children' => fn ($q) => $q->where('is_active', true)->where('show_in_menu', true)])])
                ->whereNull('parent_id')->where('is_active', true)->where('show_in_menu', true)->orderBy('sort_order')->get()->map($toArray)->all());
            $view->with('menuCategories', collect($menu)->map($toObject));
            $view->with('footerPages', collect(Cache::remember('footer_pages', 600, fn () => Page::where('is_active', true)->where('show_in_footer', true)->orderBy('title')->get(['title', 'slug'])->toArray()))->map(fn ($p) => (object) $p));
        });
    }
}
