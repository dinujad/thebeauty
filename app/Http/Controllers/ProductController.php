<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Support\Seo;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(string $slug)
    {
        $product = Product::published()->where('slug', $slug)
            ->with(['brand', 'categories.parent', 'tags', 'images', 'productAttributes', 'variations', 'approvedReviews'])
            ->firstOrFail();
        $product->increment('views');

        $cat = $product->primaryCategory();
        seo()->fromModel($product)->type('product')
            ->canonical($product->canonical_url ?: $product->url)
            ->image($product->og_image ? media($product->og_image) : $product->image_url)
            ->meta('product:price:amount', number_format($product->price, 2, '.', ''))
            ->meta('product:price:currency', setting('currency_code', 'LKR'))
            ->meta('product:availability', $product->inStock() ? 'in stock' : 'out of stock')
            ->schema(Seo::product($product));
        if ($product->brand) seo()->meta('product:brand', $product->brand->name);
        if ($faq = Seo::faq($product->faqs ?? [])) seo()->schema($faq);
        seo()->crumb('Home', url('/'));
        if ($cat) {
            foreach ($cat->ancestors() as $a) seo()->crumb($a->name, $a->url);
            seo()->crumb($cat->name, $cat->url);
        }
        seo()->crumb($product->name, $product->url);

        return view('product.show', [
            'product' => $product,
            'related' => $product->related(),
            'upsells' => $product->upsells(),
            'variationsJson' => $product->activeVariations()->values()->map(fn ($v) => [
                'id' => $v->id, 'options' => $v->options, 'price' => money($v->price),
                'regular' => $v->price < $v->regular_price ? money($v->regular_price) : null,
                'in_stock' => $v->inStock(), 'sku' => $v->sku, 'image' => $v->image ? media($v->image) : null,
                'discount' => $v->price < $v->regular_price ? round(($v->regular_price - $v->price) / $v->regular_price * 100) : null,
            ]),
        ]);
    }

    public function quickView(Product $product)
    {
        abort_unless($product->status === 'published', 404);
        $product->load(['brand', 'images', 'productAttributes', 'variations']);

        return view('product.quick', compact('product'));
    }

    public function review(Request $request, Product $product)
    {
        abort_unless($product->reviews_allowed, 403);
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'nullable|email|max:120',
            'rating' => 'required|integer|min:1|max:5', 'title' => 'nullable|string|max:120', 'body' => 'required|string|min:10|max:2000',
        ]);
        $product->reviews()->create($data + ['user_id' => auth()->id(), 'is_approved' => setting('reviews_auto_approve') === '1']);

        return back()->with('success', 'Thank you! Your review has been submitted'.(setting('reviews_auto_approve') === '1' ? '.' : ' and will appear after approval.'));
    }
}
