<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_approved' => 'bool'];

    public function product() { return $this->belongsTo(Product::class); }
    public function user() { return $this->belongsTo(User::class); }

    protected static function booted(): void
    {
        $sync = fn (Review $r) => $r->product?->refreshRating();
        static::saved($sync);
        static::deleted($sync);
    }
}
