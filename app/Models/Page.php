<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasSeo;

    protected string $seoName = 'title';
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'bool', 'show_in_footer' => 'bool', 'robots_index' => 'bool', 'robots_follow' => 'bool'];
    public function getUrlAttribute(): string { return route('page.show', $this->slug); }
}
