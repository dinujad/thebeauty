<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;

class SeoController extends Controller
{
    public function sitemap()
    {
        $xml = view('seo.sitemap', [
            'products' => Product::listable()->where('robots_index', true)->with('images')->get(['id', 'slug', 'name', 'featured_image', 'featured_image_alt', 'updated_at']),
            'categories' => Category::where('is_active', true)->where('robots_index', true)->whereHas('products', fn ($q) => $q->listable())->get(['slug', 'updated_at']),
            'brands' => Brand::where('is_active', true)->where('robots_index', true)->whereHas('products', fn ($q) => $q->listable())->get(['slug', 'updated_at']),
            'pages' => Page::where('is_active', true)->where('robots_index', true)->get(['slug', 'updated_at']),
            'posts' => Post::published()->where('robots_index', true)->get(['slug', 'updated_at', 'image', 'title']),
        ])->render();

        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".$xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $default = "User-agent: *\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /wishlist\nDisallow: /search\nDisallow: /*?*sort=\nAllow: /";
        $body = setting('robots_txt', $default);
        if (setting('discourage_search') === '1') $body = "User-agent: *\nDisallow: /";
        $body = rtrim($body)."\n\nSitemap: ".route('sitemap')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }

    /** Google Merchant Center product feed (RSS 2.0). */
    public function merchantFeed()
    {
        $products = Product::listable()->with(['brand', 'categories', 'images', 'variations'])->get();
        $xml = view('seo.merchant', compact('products'))->render();

        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".$xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
