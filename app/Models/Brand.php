<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasSeo;

    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'bool', 'is_featured' => 'bool', 'robots_index' => 'bool', 'robots_follow' => 'bool'];

    public function products() { return $this->hasMany(Product::class); }
    public function getUrlAttribute(): string { return route('brand.show', $this->slug); }
    public function getLogoUrlAttribute(): ?string { return $this->logo ? media($this->logo) : null; }
}
