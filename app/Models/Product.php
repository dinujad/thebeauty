<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = [
        'is_featured' => 'bool', 'manage_stock' => 'bool', 'sold_individually' => 'bool', 'reviews_allowed' => 'bool',
        'robots_index' => 'bool', 'robots_follow' => 'bool',
        'skin_types' => 'array', 'concerns' => 'array', 'upsell_ids' => 'array', 'cross_sell_ids' => 'array', 'faqs' => 'array',
        'sale_starts_at' => 'datetime', 'sale_ends_at' => 'datetime', 'published_at' => 'datetime',
        'regular_price' => 'float', 'sale_price' => 'float', 'rating_avg' => 'float',
    ];

    public const SKIN_TYPES = ['All Skin Types', 'Oily', 'Dry', 'Combination', 'Sensitive', 'Normal', 'Mature'];
    public const CONCERNS = ['Acne & Blemishes', 'Hyperpigmentation', 'Fine Lines & Wrinkles', 'Dullness', 'Large Pores',
        'Dehydration', 'Redness', 'Dark Circles', 'Uneven Texture', 'Sun Protection'];

    /* ---------- relations ---------- */
    public function brand() { return $this->belongsTo(Brand::class); }
    public function categories() { return $this->belongsToMany(Category::class); }
    public function tags() { return $this->belongsToMany(Tag::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function productAttributes() { return $this->hasMany(ProductAttribute::class)->orderBy('sort_order'); }
    public function variations() { return $this->hasMany(ProductVariation::class); }
    public function reviews() { return $this->hasMany(Review::class)->latest(); }
    public function approvedReviews() { return $this->hasMany(Review::class)->where('is_approved', true)->latest(); }

    /* ---------- scopes ---------- */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** Published and shown in shop / category listings. */
    public function scopeListable(Builder $q): Builder
    {
        return $q->published()->whereIn('visibility', ['visible', 'catalog']);
    }

    /** Published and findable through search. */
    public function scopeSearchable(Builder $q): Builder
    {
        return $q->published()->whereIn('visibility', ['visible', 'search']);
    }

    public function scopeOnSale(Builder $q): Builder
    {
        return $q->whereNotNull('sale_price')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'regular_price')
            ->where(fn ($w) => $w->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', now()));
    }

    /* ---------- pricing ---------- */
    public function isOnSale(): bool
    {
        if ($this->type === 'variable') {
            return $this->activeVariations()->contains(fn ($v) => $v->price < $v->regular_price);
        }
        if (! $this->sale_price || $this->sale_price <= 0 || $this->sale_price >= $this->regular_price) return false;
        if ($this->sale_starts_at && $this->sale_starts_at->isFuture()) return false;
        if ($this->sale_ends_at && $this->sale_ends_at->isPast()) return false;

        return true;
    }

    public function getPriceAttribute(): float
    {
        if ($this->type === 'variable' && $this->activeVariations()->isNotEmpty()) {
            return (float) $this->activeVariations()->min('price');
        }

        return $this->isOnSale() ? (float) $this->sale_price : (float) $this->regular_price;
    }

    public function getMaxPriceAttribute(): float
    {
        if ($this->type === 'variable' && $this->activeVariations()->isNotEmpty()) {
            return (float) $this->activeVariations()->max('price');
        }

        return $this->price;
    }

    public function getComparePriceAttribute(): ?float
    {
        if ($this->type === 'variable') {
            $v = $this->activeVariations()->filter(fn ($v) => $v->price < $v->regular_price)->sortBy('price')->first();

            return $v ? (float) $v->regular_price : null;
        }

        return $this->isOnSale() ? (float) $this->regular_price : null;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        $compare = $this->compare_price;

        return $compare ? (int) round(($compare - $this->price) / $compare * 100) : null;
    }

    public function activeVariations()
    {
        return $this->variations->where('is_active', true);
    }

    /* ---------- stock ---------- */
    public function inStock(): bool
    {
        if ($this->type === 'variable') {
            return $this->activeVariations()->contains(fn ($v) => $v->inStock());
        }
        if ($this->stock_status === 'outofstock') return false;
        if ($this->manage_stock && $this->stock_quantity <= 0) return $this->backorders !== 'no';

        return true;
    }

    public function isLowStock(): bool
    {
        $threshold = $this->low_stock_threshold ?? (int) setting('low_stock_threshold', 5);

        return $this->manage_stock && $this->stock_quantity > 0 && $this->stock_quantity <= $threshold;
    }

    /** Extra variables usable in SEO title templates. */
    public function seoVars(): array
    {
        return ['%brand%' => $this->brand?->name ?? '', '%category%' => $this->primaryCategory()?->name ?? '', '%price%' => money($this->price)];
    }

    /* ---------- presentation ---------- */
    public function getUrlAttribute(): string { return route('product.show', $this->slug); }
    public function getImageUrlAttribute(): string { return media($this->featured_image); }

    public function getHoverImageUrlAttribute(): ?string
    {
        $img = $this->images->first();

        return $img ? $img->url : null;
    }

    public function getImageAltAttribute(): string
    {
        return $this->featured_image_alt ?: trim(($this->brand?->name ? $this->brand->name.' ' : '').$this->name);
    }

    public function allImages(): array
    {
        $list = [];
        if ($this->featured_image) $list[] = ['url' => $this->image_url, 'alt' => $this->image_alt];
        foreach ($this->images as $img) $list[] = ['url' => $img->url, 'alt' => $img->alt ?: $this->image_alt];

        return $list ?: [['url' => media(null), 'alt' => $this->name]];
    }

    public function primaryCategory(): ?Category
    {
        return $this->categories->sortByDesc(fn ($c) => $c->parent_id ? 1 : 0)->first();
    }

    public function refreshRating(): void
    {
        $agg = $this->approvedReviews()->reorder()->selectRaw('AVG(rating) as a, COUNT(*) as c')->first();
        $this->forceFill(['rating_avg' => round((float) $agg->a, 2), 'rating_count' => (int) $agg->c])->saveQuietly();
    }

    public function upsells() { return static::whereIn('id', $this->upsell_ids ?? [])->listable()->get(); }
    public function crossSells() { return static::whereIn('id', $this->cross_sell_ids ?? [])->listable()->get(); }

    /** Products in the same categories (fallback: same brand). */
    public function related(int $limit = 8)
    {
        $catIds = $this->categories->pluck('id');

        return static::listable()->with(['brand', 'images', 'variations'])
            ->where('id', '!=', $this->id)
            ->where(fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $catIds))
                ->orWhere('brand_id', $this->brand_id))
            ->inRandomOrder()->limit($limit)->get();
    }
}
