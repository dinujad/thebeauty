<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Collection;

/** Session-backed shopping cart. */
class Cart
{
    private const KEY = 'cart';
    private ?Collection $cache = null;

    private function raw(): array { return session(self::KEY, []); }
    private function store(array $items): void { session([self::KEY => $items]); $this->cache = null; }

    public function add(int $productId, int $qty = 1, ?int $variationId = null): array
    {
        $product = Product::published()->with('variations')->findOrFail($productId);
        $variation = null;
        if ($product->type === 'variable') {
            $variation = $variationId ? $product->variations->firstWhere('id', $variationId) : null;
            if (! $variation || ! $variation->is_active) return [false, 'Please select product options.'];
            if (! $variation->inStock()) return [false, 'This option is out of stock.'];
        } elseif (! $product->inStock()) {
            return [false, 'Sorry, this product is out of stock.'];
        }

        $key = $productId.'-'.($variation?->id ?? 0);
        $items = $this->raw();
        $newQty = ($items[$key]['qty'] ?? 0) + max(1, $qty);
        if ($product->sold_individually) $newQty = 1;
        $max = $this->maxQty($product, $variation);
        if ($max !== null && $newQty > $max) {
            $newQty = $max;
            if ($max <= 0) return [false, 'Sorry, this product is out of stock.'];
        }
        $items[$key] = ['product_id' => $productId, 'variation_id' => $variation?->id, 'qty' => $newQty];
        $this->store($items);

        return [true, $product->name.' added to your bag.'];
    }

    private function maxQty(Product $p, ?ProductVariation $v): ?int
    {
        if ($v) return $v->stock_quantity !== null && $v->stock_status !== 'onbackorder' ? $v->stock_quantity : null;
        if ($p->manage_stock && $p->backorders === 'no') return $p->stock_quantity;

        return null;
    }

    public function update(string $key, int $qty): void
    {
        $items = $this->raw();
        if (! isset($items[$key])) return;
        if ($qty <= 0) unset($items[$key]);
        else $items[$key]['qty'] = $qty;
        $this->store($items);
    }

    public function remove(string $key): void { $items = $this->raw(); unset($items[$key]); $this->store($items); }
    public function clear(): void { session()->forget([self::KEY, 'coupon']); $this->cache = null; }

    /** Resolved line items. */
    public function items(): Collection
    {
        if ($this->cache) return $this->cache;
        $raw = $this->raw();
        $products = Product::with(['variations', 'brand'])->whereIn('id', collect($raw)->pluck('product_id'))->get()->keyBy('id');
        $lines = collect();
        foreach ($raw as $key => $row) {
            $p = $products[$row['product_id']] ?? null;
            if (! $p) continue;
            $v = $row['variation_id'] ? $p->variations->firstWhere('id', $row['variation_id']) : null;
            if ($p->type === 'variable' && ! $v) continue;
            $price = $v ? $v->price : $p->price;
            $lines->put($key, (object) [
                'key' => $key, 'product' => $p, 'variation' => $v, 'qty' => $row['qty'],
                'name' => $p->name, 'options' => $v?->label, 'price' => $price,
                'regular' => $v ? $v->regular_price : $p->regular_price,
                'image' => $v && $v->image ? media($v->image) : $p->image_url,
                'sku' => $v?->sku ?: $p->sku,
                'total' => round($price * $row['qty'], 2),
            ]);
        }

        return $this->cache = $lines;
    }

    public function count(): int { return (int) $this->items()->sum('qty'); }
    public function subtotal(): float { return round($this->items()->sum('total'), 2); }

    public function coupon(): ?Coupon
    {
        $code = session('coupon');
        if (! $code) return null;
        $c = Coupon::where('code', $code)->first();
        if (! $c || $c->validateFor($this->subtotal())) { session()->forget('coupon'); return null; }

        return $c;
    }

    public function discount(): float { return $this->coupon()?->discountFor($this->subtotal()) ?? 0; }

    public function shipping(): float
    {
        if ($this->count() === 0) return 0;
        if ($this->coupon()?->type === 'free_shipping') return 0;
        $threshold = (float) setting('free_shipping_threshold', 0);
        if ($threshold > 0 && $this->subtotal() >= $threshold) return 0;

        return (float) setting('shipping_flat_rate', 0);
    }

    public function total(): float { return max(0, round($this->subtotal() - $this->discount() + $this->shipping(), 2)); }

    public function freeShippingRemaining(): float
    {
        $threshold = (float) setting('free_shipping_threshold', 0);

        return $threshold > 0 ? max(0, $threshold - $this->subtotal()) : 0;
    }

    public function summary(): array
    {
        return [
            'count' => $this->count(),
            'subtotal' => money($this->subtotal()),
            'discount' => $this->discount() > 0 ? money($this->discount()) : null,
            'shipping' => $this->shipping() > 0 ? money($this->shipping()) : 'Free',
            'total' => money($this->total()),
        ];
    }
}
