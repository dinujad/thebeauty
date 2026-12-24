<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\Testimonial;
use App\Support\Seo;

class HomeController extends Controller
{
    public function index()
    {
        $with = ['brand', 'images', 'variations'];

        seo()->title(setting('home_meta_title', setting('site_name', config('app.name')).' | '.setting('site_tagline', 'Authentic Beauty & Cosmetics')), true)
            ->description(setting('home_meta_description', setting('site_description')))
            ->canonical(url('/'))
            ->schema(Seo::organization())
            ->schema(Seo::website());

        return view('home', [
            'heroes' => Banner::active()->where('position', 'hero')->get(),
            'promos' => Banner::active()->where('position', 'promo')->take(3)->get(),
            'strips' => Banner::active()->where('position', 'strip')->get(),
            'categories' => Category::where('is_active', true)->where('is_featured', true)->orderBy('sort_order')->take(10)->get(),
            'offers' => Product::listable()->onSale()->with($with)->latest()->take(10)->get(),
            'bestSellers' => Product::listable()->with($with)->orderByDesc('total_sales')->orderByDesc('is_featured')->take(10)->get(),
            'newArrivals' => Product::listable()->with($with)->latest('published_at')->latest()->take(10)->get(),
            'featured' => Product::listable()->where('is_featured', true)->with($with)->take(8)->get(),
            'brands' => Brand::where('is_active', true)->orderByDesc('is_featured')->orderBy('name')->take(16)->get(),
            'testimonials' => Testimonial::where('is_active', true)->latest()->take(8)->get(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
        ]);
    }
}
