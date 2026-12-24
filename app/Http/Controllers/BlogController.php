<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Product;

class BlogController extends Controller
{
    public function index()
    {
        $posts = Post::published()->latest('published_at')->paginate(9);
        seo()->title(setting('blog_meta_title', 'Beauty Blog – Tips, Routines & Reviews'))
            ->description(setting('blog_meta_description', 'Expert skincare routines, makeup tutorials and honest product reviews.'))
            ->canonical(route('blog'))->paginate($posts)->crumb('Home', url('/'))->crumb('Blog', route('blog'));

        return view('blog.index', compact('posts'));
    }

    public function show(string $slug)
    {
        $post = Post::published()->where('slug', $slug)->firstOrFail();
        seo()->fromModel($post, $post->excerpt)->type('article')->canonical($post->canonical_url ?: $post->url)
            ->image($post->og_image ? media($post->og_image) : $post->image_url)
            ->meta('article:published_time', optional($post->published_at ?? $post->created_at)->toIso8601String())
            ->schema(array_filter([
                '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->title,
                'image' => $post->image_url, 'datePublished' => optional($post->published_at ?? $post->created_at)->toIso8601String(),
                'dateModified' => $post->updated_at->toIso8601String(),
                'author' => ['@type' => 'Person', 'name' => $post->author ?: setting('site_name')],
                'publisher' => ['@type' => 'Organization', 'name' => setting('site_name', config('app.name'))],
                'mainEntityOfPage' => $post->url, 'description' => $post->seoDescription($post->excerpt),
            ]))
            ->crumb('Home', url('/'))->crumb('Blog', route('blog'))->crumb($post->title, $post->url);

        return view('blog.show', [
            'post' => $post,
            'recent' => Post::published()->where('id', '!=', $post->id)->latest('published_at')->take(3)->get(),
            'products' => Product::listable()->with(['brand', 'images', 'variations'])->where('is_featured', true)->take(4)->get(),
        ]);
    }
}
