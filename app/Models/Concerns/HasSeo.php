<?php

namespace App\Models\Concerns;

trait HasSeo
{
    public static function seoFields(): array
    {
        return ['meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'robots_index',
            'robots_follow', 'og_title', 'og_description', 'og_image', 'seo_score'];
    }

    /** Fallback field used for the title when no meta title is set. */
    protected function seoNameField(): string
    {
        return property_exists($this, 'seoName') ? $this->seoName : 'name';
    }

    public function seoTitle(): string
    {
        $sep = setting('seo_title_separator', '|');

        $vars = ['%title%' => $this->{$this->seoNameField()}, '%sep%' => $sep, '%sitename%' => setting('site_name', config('app.name'))]
            + (method_exists($this, 'seoVars') ? $this->seoVars() : []);
        $template = $this->meta_title ?: setting('seo_title_format', '%title% %sep% %sitename%');

        return trim(preg_replace('/\s+/', ' ', strtr($template, $vars)));
    }

    public function seoDescription(?string $fallback = null): string
    {
        return $this->meta_description ?: str_limit_words($fallback ?? ($this->short_description ?? $this->description ?? $this->excerpt ?? $this->content ?? ''), 28);
    }

    public function seoRobots(): string
    {
        return ($this->robots_index ? 'index' : 'noindex').','.($this->robots_follow ? 'follow' : 'nofollow');
    }

    public function scopeActive($q)
    {
        return $q->where($this->getTable().'.is_active', true);
    }
}
