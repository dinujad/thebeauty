<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $guarded = ['id'];
    public function products() { return $this->belongsToMany(Product::class); }
    public function getUrlAttribute(): string { return route('shop', ['tag' => $this->slug]); }
}
