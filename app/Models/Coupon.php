<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['expires_at' => 'datetime', 'is_active' => 'bool'];

    /** Returns null when valid, or an error message. */
    public function validateFor(float $subtotal): ?string
    {
        if (! $this->is_active) return 'This coupon is not active.';
        if ($this->expires_at && $this->expires_at->isPast()) return 'This coupon has expired.';
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) return 'This coupon usage limit has been reached.';
        if ($this->min_spend && $subtotal < $this->min_spend) return 'Minimum spend for this coupon is '.money($this->min_spend).'.';

        return null;
    }

    public function discountFor(float $subtotal): float
    {
        return match ($this->type) {
            'percent' => round($subtotal * min(100, $this->amount) / 100, 2),
            'fixed' => min($subtotal, (float) $this->amount),
            default => 0,
        };
    }
}
