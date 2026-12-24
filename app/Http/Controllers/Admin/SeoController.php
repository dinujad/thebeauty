<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

/** Site-wide SEO audit: missing/duplicate meta, thin content, missing alt text and identifiers. */
class SeoController extends AdminController
{
    public function index()
    {
        $products = Product::with('images')->get();
        $issues = [];
        $titles = $products->groupBy(fn ($p) => mb_strtolower($p->meta_title ?: $p->name))->filter(fn ($g) => $g->count() > 1);
        $descs = $products->filter(fn ($p) => $p->meta_description)->groupBy(fn ($p) => mb_strtolower($p->meta_description))->filter(fn ($g) => $g->count() > 1);

        foreach ($products as $p) {
            $list = [];
            if (! $p->meta_title) $list[] = 'Missing meta title';
            elseif (mb_strlen($p->meta_title) > 60) $list[] = 'Meta title too long ('.mb_strlen($p->meta_title).' chars)';
            if (! $p->meta_description) $list[] = 'Missing meta description';
            elseif (mb_strlen($p->meta_description) < 120 || mb_strlen($p->meta_description) > 160) $list[] = 'Meta description is '.mb_strlen($p->meta_description).' chars (aim 120–160)';
            if (! $p->focus_keyword) $list[] = 'No focus keyword';
            if (str_word_count(strip_tags((string) $p->description)) < 150) $list[] = 'Thin description (under 150 words)';
            if (! $p->featured_image) $list[] = 'No featured image';
            if ($p->images->contains(fn ($i) => ! $i->alt)) $list[] = 'Gallery image missing alt text';
            if (! $p->gtin && ! $p->mpn) $list[] = 'No GTIN / MPN (Google Merchant)';
            if (! $p->brand_id) $list[] = 'No brand set';
            if ($titles->has(mb_strtolower($p->meta_title ?: $p->name))) $list[] = 'Duplicate title';
            if ($p->meta_description && $descs->has(mb_strtolower($p->meta_description))) $list[] = 'Duplicate meta description';
            if (! $p->robots_index) $list[] = 'Set to noindex';
            if ($list) $issues[] = ['product' => $p, 'issues' => $list];
        }
        usort($issues, fn ($a, $b) => $a['product']->seo_score <=> $b['product']->seo_score);

        return view('admin.seo', [
            'issues' => $issues,
            'total' => $products->count(),
            'avg' => (int) $products->avg('seo_score'),
            'good' => $products->where('seo_score', '>=', 80)->count(),
            'ok' => $products->whereBetween('seo_score', [50, 79])->count(),
            'poor' => $products->where('seo_score', '<', 50)->count(),
            'catsMissing' => Category::where(fn ($q) => $q->whereNull('meta_description')->orWhere('meta_description', ''))->get(),
            'brandsMissing' => Brand::where(fn ($q) => $q->whereNull('meta_description')->orWhere('meta_description', ''))->get(),
        ]);
    }
}
