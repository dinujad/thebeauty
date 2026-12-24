<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Support\Seo;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /** Shared listing: filters + sorting + pagination. */
    private function listing(Request $request, $query, array $view)
    {
        $query->with(['brand', 'images', 'variations']);

        if ($brands = array_filter((array) $request->input('brand'))) {
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $brands));
        }
        if ($cats = array_filter((array) $request->input('cat'))) {
            $ids = Category::whereIn('slug', $cats)->get()->flatMap->descendantIds()->unique();
            $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $ids));
        }
        if ($request->filled('min')) $query->whereRaw('COALESCE(NULLIF(sale_price,0), regular_price) >= ?', [(float) $request->min]);
        if ($request->filled('max')) $query->whereRaw('COALESCE(NULLIF(sale_price,0), regular_price) <= ?', [(float) $request->max]);
        if ($request->boolean('sale')) $query->onSale();
        if ($request->boolean('instock')) $query->where('stock_status', '!=', 'outofstock');
        foreach (['skin' => 'skin_types', 'concern' => 'concerns'] as $param => $col) {
            if ($vals = array_filter((array) $request->input($param))) {
                $query->where(function ($q) use ($vals, $col) {
                    foreach ($vals as $v) $q->orWhere($col, 'like', '%'.addcslashes(json_encode($v), '%_\\').'%');
                });
            }
        }
        if ($request->filled('tag')) $query->whereHas('tags', fn ($q) => $q->where('slug', $request->tag));
        if ($request->filled('rating')) $query->where('rating_avg', '>=', (int) $request->rating);

        match ($request->input('sort', 'default')) {
            'price-asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price,0), regular_price) asc'),
            'price-desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price,0), regular_price) desc'),
            'newest' => $query->latest(),
            'popular' => $query->orderByDesc('total_sales'),
            'rating' => $query->orderByDesc('rating_avg'),
            'name' => $query->orderBy('name'),
            default => $query->orderBy('menu_order')->orderByDesc('is_featured')->latest(),
        };

        $products = $query->paginate((int) setting('products_per_page', 24))->withQueryString();

        // Filtered URLs should not compete with the clean listing in search results.
        $filterKeys = ['brand', 'cat', 'min', 'max', 'sale', 'instock', 'skin', 'concern', 'sort', 'rating', 'tag'];
        if (collect($filterKeys)->contains(fn ($k) => $request->filled($k))) seo()->noindex();
        seo()->paginate($products)->schema(Seo::itemList($products->items()));

        return view('shop.index', $view + [
            'products' => $products,
            'filterBrands' => Brand::where('is_active', true)->withCount(['products' => fn ($q) => $q->listable()])->orderBy('name')->get()->where('products_count', '>', 0),
            'filterCategories' => Category::whereNull('parent_id')->where('is_active', true)->with('children')->orderBy('sort_order')->get(),
        ]);
    }

    public function index(Request $request)
    {
        seo()->title(setting('shop_meta_title', 'Shop All Beauty Products'))
            ->description(setting('shop_meta_description', 'Shop authentic skincare, makeup, haircare and fragrance online in Sri Lanka.'))
            ->canonical(route('shop'))->crumb('Home', url('/'))->crumb('Shop', route('shop'));

        return $this->listing($request, Product::listable(), ['heading' => 'Shop All', 'intro' => null]);
    }

    public function sale(Request $request)
    {
        seo()->title('Beauty Deals & Offers – Up to 50% Off')->description('Grab the best beauty deals on skincare, makeup and fragrance. Limited-time offers on authentic brands.')
            ->canonical(route('sale'))->crumb('Home', url('/'))->crumb('On Sale', route('sale'));

        return $this->listing($request, Product::listable()->onSale(), ['heading' => 'On Sale', 'intro' => 'Your favourite brands at irresistible prices. Limited time only.']);
    }

    public function newArrivals(Request $request)
    {
        seo()->title('New Arrivals – Latest Beauty Launches')->description('Discover the newest skincare, makeup and haircare launches, just landed.')
            ->canonical(route('new'))->crumb('Home', url('/'))->crumb('New Arrivals', route('new'));

        return $this->listing($request, Product::listable()->where('created_at', '>=', now()->subDays(60)), ['heading' => "What's New", 'intro' => 'Fresh drops from the brands you love.']);
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->with('children')->firstOrFail();
        seo()->fromModel($category)->canonical($category->canonical_url ?: $category->url)->image($category->image ? $category->image_url : null);
        seo()->crumb('Home', url('/'));
        foreach ($category->ancestors() as $a) seo()->crumb($a->name, $a->url);
        seo()->crumb($category->name, $category->url);

        $query = Product::listable()->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $category->descendantIds()));

        return $this->listing($request, $query, ['heading' => $category->name, 'intro' => $category->description, 'category' => $category]);
    }

    public function brands()
    {
        seo()->title('Shop by Brand – All Beauty Brands A–Z')->description('Browse all authentic beauty brands we stock, from K-beauty favourites to UK skincare icons.')
            ->canonical(route('brands'))->crumb('Home', url('/'))->crumb('Brands', route('brands'));
        $brands = Brand::where('is_active', true)->withCount(['products' => fn ($q) => $q->listable()])->orderBy('name')->get()
            ->groupBy(fn ($b) => ctype_alpha($b->name[0]) ? strtoupper($b->name[0]) : '#');

        return view('shop.brands', compact('brands'));
    }

    public function brand(Request $request, string $slug)
    {
        $brand = Brand::where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (! Product::listable()->where('brand_id', $brand->id)->exists()) seo()->noindex();
        seo()->fromModel($brand)->canonical($brand->canonical_url ?: $brand->url)->image($brand->logo_url)
            ->crumb('Home', url('/'))->crumb('Brands', route('brands'))->crumb($brand->name, $brand->url);

        return $this->listing($request, Product::listable()->where('brand_id', $brand->id), ['heading' => $brand->name, 'intro' => $brand->description, 'brand' => $brand]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->input('q'));
        seo()->title($q ? 'Search results for “'.$q.'”' : 'Search')->noindex()->crumb('Home', url('/'))->crumb('Search');
        $query = Product::searchable();
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('sku', 'like', "%$q%")
                ->orWhere('short_description', 'like', "%$q%")->orWhere('focus_keyword', 'like', "%$q%")
                ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%$q%"))
                ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', "%$q%")));
        }

        return $this->listing($request, $query, ['heading' => $q ? 'Results for “'.$q.'”' : 'Search', 'intro' => null, 'searchTerm' => $q]);
    }

    public function suggest(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) return response()->json(['products' => [], 'categories' => [], 'brands' => []]);

        return response()->json([
            'products' => Product::searchable()->with(['brand', 'variations'])
                ->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('sku', 'like', "%$q%")->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%$q%")))
                ->orderByDesc('total_sales')->take(6)->get()
                ->map(fn ($p) => ['name' => $p->name, 'url' => $p->url, 'image' => $p->image_url, 'brand' => $p->brand?->name, 'price' => money($p->price), 'compare' => $p->compare_price ? money($p->compare_price) : null]),
            'categories' => Category::where('is_active', true)->where('name', 'like', "%$q%")->take(4)->get()->map(fn ($c) => ['name' => $c->name, 'url' => $c->url]),
            'brands' => Brand::where('is_active', true)->where('name', 'like', "%$q%")->take(4)->get()->map(fn ($b) => ['name' => $b->name, 'url' => $b->url]),
            'all' => route('search', ['q' => $q]),
        ]);
    }
}
