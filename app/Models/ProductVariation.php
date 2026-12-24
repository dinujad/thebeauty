<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariation extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['options' => 'array', 'is_active' => 'bool', 'regular_price' => 'float', 'sale_price' => 'float'];

    public function product() { return $this->belongsTo(Product::class); }

    public function getPriceAttribute(): float
    {
        return ($this->sale_price !== null && $this->sale_price > 0 && $this->sale_price < $this->regular_price)
            ? (float) $this->sale_price : (float) $this->regular_price;
    }

    public function getLabelAttribute(): string
    {
        return collect($this->options ?? [])->map(fn ($v, $k) => "$k: $v")->implode(', ');
    }

    public function inStock(): bool
    {
        return $this->stock_status !== 'outofstock' && ($this->stock_quantity === null || $this->stock_quantity > 0 || $this->stock_status === 'onbackorder');
    }
}
