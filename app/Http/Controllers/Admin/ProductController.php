<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Tag;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends AdminController
{
    public function index(Request $request)
    {
        $q = Product::with(['brand', 'categories', 'variations']);
        if ($s = $request->input('s')) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%"));
        if ($st = $request->input('status')) $q->where('status', $st);
        if ($c = $request->input('category')) $q->whereHas('categories', fn ($w) => $w->where('categories.id', $c));
        if ($b = $request->input('brand')) $q->where('brand_id', $b);
        if ($stock = $request->input('stock')) $q->where('stock_status', $stock);
        if ($request->input('seo') === 'poor') $q->where('seo_score', '<', 50);
        if ($request->input('seo') === 'good') $q->where('seo_score', '>=', 80);
        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'name' => $q->orderBy('name'), 'price' => $q->orderBy('regular_price'), 'stock' => $q->orderBy('stock_quantity'),
            'sales' => $q->orderByDesc('total_sales'), 'seo' => $q->orderBy('seo_score'), default => $q->latest(),
        };

        return view('admin.products.index', [
            'products' => $q->paginate(20)->withQueryString(),
            'categories' => Category::tree(), 'brands' => Brand::orderBy('name')->get(),
            'counts' => Product::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function create()
    {
        return $this->form(new Product(['status' => 'published', 'visibility' => 'visible', 'type' => 'simple', 'manage_stock' => true,
            'stock_status' => 'instock', 'backorders' => 'no', 'reviews_allowed' => true, 'robots_index' => true, 'robots_follow' => true, 'schema_type' => 'Product']));
    }

    public function edit(Product $product)
    {
        $product->load(['categories', 'tags', 'images', 'productAttributes', 'variations', 'brand']);

        return $this->form($product);
    }

    private function form(Product $product)
    {
        $linkedIds = array_merge($product->upsell_ids ?? [], $product->cross_sell_ids ?? []);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::tree(),
            'brands' => Brand::orderBy('name')->get(),
            'allTags' => Tag::orderBy('name')->pluck('name'),
            'linked' => Product::whereIn('id', $linkedIds)->get(['id', 'name', 'sku'])->keyBy('id'),
        ]);
    }

    private function rules(?Product $product = null): array
    {
        return [
            'name' => 'required|string|max:255', 'slug' => 'nullable|string|max:255',
            'type' => 'required|in:simple,variable', 'status' => 'required|in:published,draft,pending',
            'visibility' => 'required|in:visible,catalog,search,hidden',
            'short_description' => 'nullable|string', 'description' => 'nullable|string',
            'how_to_use' => 'nullable|string', 'ingredients' => 'nullable|string',
            'brand_id' => 'nullable|exists:brands,id', 'size' => 'nullable|string|max:60', 'country_of_origin' => 'nullable|string|max:80',
            'sku' => 'nullable|string|max:100|unique:products,sku'.($product ? ','.$product->id : ''),
            'regular_price' => 'nullable|numeric|min:0', 'sale_price' => 'nullable|numeric|min:0|lt:regular_price',
            'sale_starts_at' => 'nullable|date', 'sale_ends_at' => 'nullable|date|after_or_equal:sale_starts_at',
            'stock_quantity' => 'nullable|integer', 'stock_status' => 'required|in:instock,outofstock,onbackorder',
            'backorders' => 'required|in:no,notify,yes', 'low_stock_threshold' => 'nullable|integer|min:0',
            'weight' => 'nullable|numeric|min:0', 'length' => 'nullable|numeric|min:0', 'width' => 'nullable|numeric|min:0', 'height' => 'nullable|numeric|min:0',
            'shipping_class' => 'nullable|string|max:60', 'purchase_note' => 'nullable|string', 'menu_order' => 'nullable|integer',
            'badge' => 'nullable|string|max:30', 'gtin' => 'nullable|string|max:20', 'mpn' => 'nullable|string|max:60',
            'secondary_keywords' => 'nullable|string|max:255', 'twitter_title' => 'nullable|string|max:255', 'twitter_description' => 'nullable|string|max:500',
            'schema_type' => 'nullable|in:Product,IndividualProduct,ProductGroup',
            'featured_image_file' => 'nullable|image|max:5120', 'gallery_files.*' => 'nullable|image|max:5120',
            'published_at' => 'nullable|date', 'categories' => 'nullable|array', 'categories.*' => 'integer|exists:categories,id',
        ] + $this->seoRules();
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());
        $product = DB::transaction(fn () => $this->save($request, new Product()));

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product “'.$product->name.'” published.');
    }

    public function update(Request $request, Product $product)
    {
        $request->validate($this->rules($product));
        $oldUrl = $product->url;
        DB::transaction(fn () => $this->save($request, $product));
        $this->trackSlugChange($oldUrl, $product->url);

        return back()->with('success', 'Product updated.');
    }

    private function save(Request $request, Product $product): Product
    {
        $data = $request->only(['name', 'type', 'status', 'visibility', 'short_description', 'description', 'how_to_use', 'ingredients',
            'brand_id', 'size', 'country_of_origin', 'sku', 'sale_starts_at', 'sale_ends_at', 'stock_status', 'backorders',
            'low_stock_threshold', 'weight', 'length', 'width', 'height', 'shipping_class', 'purchase_note', 'badge', 'gtin', 'mpn',
            'secondary_keywords', 'twitter_title', 'twitter_description', 'schema_type', 'featured_image_alt', 'tax_status']);
        $data['slug'] = $this->uniqueSlug(Product::class, $request->input('slug'), $request->input('name'), $product->id);
        $data['regular_price'] = (float) $request->input('regular_price', 0);
        $data['sale_price'] = $request->filled('sale_price') ? (float) $request->input('sale_price') : null;
        $data['stock_quantity'] = (int) $request->input('stock_quantity', 0);
        $data['menu_order'] = (int) $request->input('menu_order', 0);
        $data['sku'] = $data['sku'] ?: null;
        foreach (['is_featured', 'manage_stock', 'sold_individually', 'reviews_allowed'] as $b) $data[$b] = $request->boolean($b);
        $data['skin_types'] = array_values((array) $request->input('skin_types', []));
        $data['concerns'] = array_values((array) $request->input('concerns', []));
        $data['upsell_ids'] = array_map('intval', array_filter((array) $request->input('upsell_ids', [])));
        $data['cross_sell_ids'] = array_map('intval', array_filter((array) $request->input('cross_sell_ids', [])));
        $data['faqs'] = collect($request->input('faqs', []))->filter(fn ($f) => ! empty($f['q']))->map(fn ($f) => ['q' => trim($f['q']), 'a' => trim($f['a'] ?? '')])->values()->all();
        $data['published_at'] = $request->input('published_at') ?: ($product->published_at ?? now());
        if ($data['manage_stock'] && $data['type'] === 'simple' && $data['backorders'] === 'no') {
            $data['stock_status'] = $data['stock_quantity'] > 0 ? 'instock' : 'outofstock';
        }
        $data += $this->seoData($request, $product, 'products');

        if ($request->hasFile('featured_image_file')) {
            Uploader::delete($product->featured_image);
            $data['featured_image'] = Uploader::store($request->file('featured_image_file'), 'products', $data['name']);
        } elseif ($request->boolean('remove_featured_image')) {
            Uploader::delete($product->featured_image);
            $data['featured_image'] = null;
        }

        $product->fill($data)->save();
        $product->categories()->sync((array) $request->input('categories', []));

        // Tags (comma separated, created on the fly)
        $tagIds = collect(explode(',', (string) $request->input('tags')))->map(fn ($t) => trim($t))->filter()->unique()
            ->map(fn ($t) => Tag::firstOrCreate(['slug' => Str::slug($t)], ['name' => $t])->id);
        $product->tags()->sync($tagIds);

        // Gallery: update alts/order, delete removed, add new uploads
        $keep = collect($request->input('gallery', []));
        foreach ($product->images as $img) {
            if (! $keep->has($img->id)) { Uploader::delete($img->path); $img->delete(); continue; }
            $img->update(['alt' => $keep[$img->id]['alt'] ?? null, 'sort_order' => (int) ($keep[$img->id]['sort'] ?? 0)]);
        }
        $sort = (int) $product->images()->max('sort_order');
        foreach ((array) $request->file('gallery_files', []) as $i => $file) {
            if ($path = Uploader::store($file, 'products', $data['name'].'-'.($sort + $i + 1))) {
                $product->images()->create(['path' => $path, 'alt' => $data['name'].' '.($sort + $i + 2), 'sort_order' => $sort + $i + 1]);
            }
        }

        // Attributes
        $product->productAttributes()->delete();
        foreach (array_values((array) $request->input('attributes', [])) as $i => $a) {
            $values = collect(preg_split('/\s*\|\s*/', (string) ($a['values'] ?? '')))->filter()->values()->all();
            if (empty($a['name']) || ! $values) continue;
            $product->productAttributes()->create(['name' => trim($a['name']), 'values' => $values, 'visible' => ! empty($a['visible']),
                'used_for_variations' => ! empty($a['variation']), 'sort_order' => $i]);
        }

        // Variations
        if ($product->type === 'variable') {
            $seen = [];
            foreach ((array) $request->input('variations', []) as $i => $v) {
                $options = array_filter((array) ($v['options'] ?? []));
                if (! $options) continue;
                $row = [
                    'options' => $options, 'sku' => $v['sku'] ?? null,
                    'regular_price' => (float) ($v['regular_price'] ?? 0),
                    'sale_price' => isset($v['sale_price']) && $v['sale_price'] !== '' ? (float) $v['sale_price'] : null,
                    'stock_quantity' => isset($v['stock_quantity']) && $v['stock_quantity'] !== '' ? (int) $v['stock_quantity'] : null,
                    'stock_status' => $v['stock_status'] ?? 'instock', 'swatch_color' => $v['swatch_color'] ?? null,
                    'is_active' => ! empty($v['is_active']),
                ];
                if ($row['stock_quantity'] !== null && $row['stock_status'] !== 'onbackorder') $row['stock_status'] = $row['stock_quantity'] > 0 ? 'instock' : 'outofstock';
                $model = ! empty($v['id']) ? $product->variations()->find($v['id']) : null;
                if ($file = $request->file("variations.$i.image_file")) {
                    if ($model) Uploader::delete($model->image);
                    $row['image'] = Uploader::store($file, 'products', $product->name.'-'.implode('-', $options));
                }
                $model ? $model->update($row) : $model = $product->variations()->create($row);
                $seen[] = $model->id;
            }
            $product->variations()->whereNotIn('id', $seen)->delete();
        } else {
            $product->variations()->delete();
        }

        return $product;
    }

    public function destroy(Product $product)
    {
        $this->deleteProduct($product);

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    private function deleteProduct(Product $product): void
    {
        Uploader::delete($product->featured_image);
        foreach ($product->images as $img) Uploader::delete($img->path);
        $product->delete();
    }

    public function bulk(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        $action = $request->input('action');
        $products = Product::whereIn('id', $ids)->get();
        match ($action) {
            'delete' => $products->each(fn ($p) => $this->deleteProduct($p)),
            'publish' => Product::whereIn('id', $ids)->update(['status' => 'published']),
            'draft' => Product::whereIn('id', $ids)->update(['status' => 'draft']),
            'feature' => Product::whereIn('id', $ids)->update(['is_featured' => true]),
            'unfeature' => Product::whereIn('id', $ids)->update(['is_featured' => false]),
            'outofstock' => Product::whereIn('id', $ids)->update(['stock_status' => 'outofstock']),
            'instock' => Product::whereIn('id', $ids)->update(['stock_status' => 'instock']),
            default => null,
        };

        return back()->with('success', count($ids).' product(s) updated.');
    }

    public function duplicate(Product $product)
    {
        $product->load(['categories', 'tags', 'images', 'productAttributes', 'variations']);
        $copy = $product->replicate(['views', 'total_sales', 'rating_avg', 'rating_count']);
        $copy->name = $product->name.' (Copy)';
        $copy->slug = $this->uniqueSlug(Product::class, null, $copy->name);
        $copy->sku = $product->sku ? $product->sku.'-copy-'.Str::lower(Str::random(3)) : null;
        $copy->status = 'draft';
        $copy->save();
        $copy->categories()->sync($product->categories->pluck('id'));
        $copy->tags()->sync($product->tags->pluck('id'));
        foreach ($product->images as $img) $copy->images()->create($img->only(['path', 'alt', 'sort_order']));
        foreach ($product->productAttributes as $a) $copy->productAttributes()->create($a->only(['name', 'values', 'visible', 'used_for_variations', 'sort_order']));
        foreach ($product->variations as $v) $copy->variations()->create(collect($v->getAttributes())->except(['id', 'product_id', 'created_at', 'updated_at'])->merge(['options' => $v->options])->all());

        return redirect()->route('admin.products.edit', $copy)->with('success', 'Product duplicated as draft.');
    }

    /** JSON: product lookup for upsell / cross-sell pickers. */
    public function search(Request $request)
    {
        $s = (string) $request->input('q');

        return Product::where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%")->take(10)->get(['id', 'name', 'sku']);
    }

    /** JSON: unique slug suggestion. */
    public function slug(Request $request)
    {
        $models = ['product' => Product::class, 'category' => Category::class, 'brand' => Brand::class,
            'page' => \App\Models\Page::class, 'post' => \App\Models\Post::class];
        $class = $models[$request->input('type', 'product')] ?? Product::class;

        return ['slug' => $this->uniqueSlug($class, $request->input('slug'), (string) $request->input('name'), $request->integer('id') ?: null)];
    }

    /** Image upload from the rich text editor. */
    public function editorUpload(Request $request)
    {
        $request->validate(['image' => 'required|image|max:5120']);

        return ['url' => media(Uploader::store($request->file('image'), 'content', $request->input('name')))];
    }
}
