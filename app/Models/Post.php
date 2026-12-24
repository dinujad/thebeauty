<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasSeo;

    protected string $seoName = 'title';
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'bool', 'published_at' => 'datetime', 'robots_index' => 'bool', 'robots_follow' => 'bool'];
    public function getUrlAttribute(): string { return route('blog.show', $this->slug); }
    public function getImageUrlAttribute(): string { return media($this->image); }
    public function scopePublished($q) { return $q->where('is_active', true)->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now())); }
}
