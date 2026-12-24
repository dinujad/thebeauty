<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasSeo;

    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'bool', 'show_in_menu' => 'bool', 'is_featured' => 'bool', 'robots_index' => 'bool', 'robots_follow' => 'bool'];

    public function parent() { return $this->belongsTo(Category::class, 'parent_id'); }
    public function children() { return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('name'); }
    public function products() { return $this->belongsToMany(Product::class); }

    public function getUrlAttribute(): string { return route('category.show', $this->slug); }
    public function getImageUrlAttribute(): string { return media($this->image); }

    /** IDs of this category and every descendant. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }

    public function ancestors(): array
    {
        $list = [];
        $c = $this->parent;
        while ($c) {
            array_unshift($list, $c);
            $c = $c->parent;
        }

        return $list;
    }

    /** Flat list for <select>, with depth prefix. */
    public static function tree(?int $parent = null, int $depth = 0, $all = null): array
    {
        $all ??= static::orderBy('sort_order')->orderBy('name')->get()->groupBy('parent_id');
        $out = [];
        foreach ($all[$parent ?? ''] ?? [] as $c) {
            $c->depth = $depth;
            $out[] = $c;
            $out = array_merge($out, static::tree($c->id, $depth + 1, $all));
        }

        return $out;
    }
}
