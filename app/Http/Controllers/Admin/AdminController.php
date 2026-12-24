<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

abstract class AdminController extends Controller
{
    protected function seoRules(): array
    {
        return [
            'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500',
            'focus_keyword' => 'nullable|string|max:255', 'canonical_url' => 'nullable|url|max:255',
            'og_title' => 'nullable|string|max:255', 'og_description' => 'nullable|string|max:500',
            'seo_score' => 'nullable|integer|min:0|max:100', 'og_image_file' => 'nullable|image|max:4096',
        ];
    }

    protected function seoData(Request $request, $model = null, string $folder = 'seo'): array
    {
        $data = $request->only(['meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'og_title', 'og_description']);
        $data['robots_index'] = ! $request->boolean('noindex');
        $data['robots_follow'] = ! $request->boolean('nofollow');
        $data['seo_score'] = (int) $request->input('seo_score', 0);
        if ($request->hasFile('og_image_file')) {
            Uploader::delete($model?->og_image);
            $data['og_image'] = Uploader::store($request->file('og_image_file'), $folder, ($request->input('name') ?: $request->input('title')).'-social');
        } elseif ($request->boolean('remove_og_image')) {
            $data['og_image'] = null;
        }

        return $data;
    }

    protected function uniqueSlug(string $modelClass, ?string $slug, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?: $source) ?: Str::lower(Str::random(6));
        $candidate = $base;
        $i = 2;
        while ($modelClass::where('slug', $candidate)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $candidate = $base.'-'.$i++;
        }

        return $candidate;
    }

    /** When a public URL changes, keep link equity with an automatic 301. */
    protected function trackSlugChange(?string $oldUrl, string $newUrl): void
    {
        if ($oldUrl && $oldUrl !== $newUrl && setting('auto_redirects', '1') === '1') {
            Redirect::track($oldUrl, $newUrl);
            Cache::forget('seo_redirects');
        }
    }

    protected function flushFrontCache(): void
    {
        Cache::forget('menu_categories');
        Cache::forget('footer_pages');
    }
}
