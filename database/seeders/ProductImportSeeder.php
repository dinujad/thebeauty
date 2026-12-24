<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Imports the real product catalogue from database/seeders/data/products.json
 * (converted from the old store's products.sql export).
 *
 * Safe to run more than once: products are matched by SKU and updated in place,
 * and only the demo products (SKU "TB-…") are removed.
 *
 * cPanel / production: php artisan db:seed --class=ProductImportSeeder --force
 */
class ProductImportSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{brands: list<array{name: string, slug: string}>, categories: list<array{name: string, slug: string, parent: ?string}>, products: list<array<string, mixed>>} $data */
        $data = json_decode(file_get_contents(database_path('seeders/data/products.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            $this->removeDemoProducts();
            $categories = $this->categories($data['categories']);
            $brands = $this->brands($data['brands']);

            foreach ($data['products'] as $row) {
                $this->importProduct($row, $brands, $categories);
            }

            $this->syncMenuWithCatalogue();
        });

        Cache::flush();
        $this->command?->info(count($data['products']).' products imported.');
    }

    private function removeDemoProducts(): void
    {
        Product::where('sku', 'like', 'TB-%')->get()->each->delete();
        Tag::doesntHave('products')->delete();
    }

    /**
     * Show a category in the main menu (and top-level ones on the home page) only when it, or one of its
     * sub-categories, has products. Re-enable any category later from Admin → Categories.
     */
    private function syncMenuWithCatalogue(): void
    {
        $withProducts = DB::table('category_product')->distinct()->pluck('category_id')->all();

        foreach (Category::all() as $category) {
            $hasProducts = in_array($category->id, $withProducts)
                || Category::where('parent_id', $category->id)->whereIn('id', $withProducts)->exists();
            $category->update(['show_in_menu' => $hasProducts, 'is_featured' => $hasProducts && $category->parent_id === null]);

            if (! $category->image && $hasProducts) {
                $category->update(['image' => $category->products()->whereNotNull('featured_image')->orderByDesc('is_featured')->orderBy('menu_order')->value('featured_image')]);
            }
        }
    }

    /**
     * @param  list<array{name: string, slug: string, parent: ?string}>  $newCategories
     * @return array<string, int> category id keyed by slug
     */
    private function categories(array $newCategories): array
    {
        foreach ($newCategories as $i => $cat) {
            $parentId = $cat['parent'] ? Category::where('slug', $cat['parent'])->value('id') : null;
            Category::firstOrCreate(['slug' => $cat['slug']], [
                'name' => $cat['name'], 'parent_id' => $parentId, 'sort_order' => $parentId ? 20 + $i : 8 + $i, 'is_featured' => ! $parentId,
                'description' => "Shop authentic {$cat['name']} online in Sri Lanka at The Beauty — original products, great prices and island-wide delivery.",
                'meta_title' => "{$cat['name']} Online in Sri Lanka | The Beauty",
                'meta_description' => "Buy original {$cat['name']} online in Sri Lanka. 100% authentic brands, best prices, island-wide delivery and cash on delivery.",
                'focus_keyword' => strtolower($cat['name']).' sri lanka',
            ]);
        }

        return Category::pluck('id', 'slug')->all();
    }

    /**
     * @param  list<array{name: string, slug: string}>  $brandList
     * @return array<string, int> brand id keyed by slug
     */
    private function brands(array $brandList): array
    {
        foreach ($brandList as $brand) {
            $name = $brand['name'];
            $logoFile = glob(public_path("uploads/brands/{$brand['slug']}.*"))[0] ?? null;
            Brand::firstOrCreate(['slug' => $brand['slug']], [
                'name' => $name,
                'logo' => $logoFile ? 'brands/'.basename($logoFile) : null,
                'description' => "Shop the {$name} range online at The Beauty — 100% authentic, imported and delivered island-wide in Sri Lanka.",
                'meta_title' => "{$name} Sri Lanka | Shop Authentic {$name} Online",
                'meta_description' => "Buy original {$name} products in Sri Lanka at the best prices. 100% authentic, island-wide delivery and cash on delivery.",
                'focus_keyword' => strtolower($name).' sri lanka',
            ]);
        }

        return Brand::pluck('id', 'slug')->all();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $brands
     * @param  array<string, int>  $categories
     */
    private function importProduct(array $row, array $brands, array $categories): void
    {
        $images = array_values(array_filter($row['images'], fn (string $path): bool => is_file(public_path('uploads/'.$path))));
        $createdAt = Carbon::parse($row['created_at']);

        $product = Product::updateOrCreate(['sku' => $row['sku']], Arr::only($row, [
            'name', 'slug', 'gtin', 'mpn', 'short_description', 'description', 'how_to_use', 'ingredients', 'size',
            'country_of_origin', 'skin_types', 'concerns', 'regular_price', 'sale_price', 'stock_quantity', 'is_featured',
            'menu_order', 'meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'robots_index',
            'featured_image_alt', 'og_title', 'og_description', 'faqs', 'seo_score',
        ]) + [
            'type' => 'simple', 'status' => 'published', 'visibility' => 'visible',
            'brand_id' => $row['brand'] ? $brands[$row['brand']] : null,
            'manage_stock' => true, 'stock_status' => $row['stock_quantity'] > 0 ? 'instock' : 'outofstock',
            'featured_image' => $images[0] ?? null,
            'published_at' => $createdAt, 'created_at' => $createdAt, 'updated_at' => Carbon::parse($row['updated_at']),
        ]);

        $product->categories()->sync(array_map(fn (string $slug): int => $categories[$slug], $row['categories']));

        $product->images()->delete();
        foreach (array_slice($images, 1) as $i => $path) {
            $product->images()->create(['path' => $path, 'alt' => $row['featured_image_alt'], 'sort_order' => $i + 1]);
        }
    }
}
