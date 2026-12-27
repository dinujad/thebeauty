<?php

namespace App\Support;

/**
 * Collects per-page SEO data (title, meta, canonical, Open Graph, JSON-LD)
 * that the layout renders into <head>.
 */
class Seo
{
    public string $title = '';
    public string $description = '';
    public ?string $canonical = null;
    public string $robots = 'index,follow';
    public string $ogType = 'website';
    public ?string $ogTitle = null;
    public ?string $ogDescription = null;
    public ?string $image = null;
    public ?string $twitterTitle = null;
    public ?string $twitterDescription = null;
    public array $schemas = [];
    public array $breadcrumbs = [];
    public array $extraMeta = [];
    public ?string $prev = null;
    public ?string $next = null;

    public function title(string $title, bool $raw = false): static
    {
        $this->title = $raw ? $title : str_replace(['%title%', '%sep%', '%sitename%'],
            [$title, setting('seo_title_separator', '|'), setting('site_name', config('app.name'))],
            setting('seo_title_format', '%title% %sep% %sitename%'));

        return $this;
    }

    public function description(?string $d): static { $this->description = trim(str_limit_words($d, 40)); return $this; }
    public function canonical(?string $url): static { $this->canonical = $url; return $this; }
    public function robots(string $r): static { $this->robots = $r; return $this; }
    public function noindex(): static { $this->robots = 'noindex,follow'; return $this; }
    public function image(?string $url): static { $this->image = $url; return $this; }
    public function type(string $t): static { $this->ogType = $t; return $this; }
    public function schema(array $s): static { $this->schemas[] = $s; return $this; }
    public function meta(string $property, string $content): static { $this->extraMeta[$property] = $content; return $this; }

    public function crumb(string $name, ?string $url = null): static
    {
        $this->breadcrumbs[] = ['name' => $name, 'url' => $url];
        return $this;
    }

    /** Apply a model using the HasSeo trait. */
    public function fromModel($m, ?string $fallbackDescription = null): static
    {
        $this->title = $m->seoTitle();
        $this->description = $m->seoDescription($fallbackDescription);
        $this->robots = $m->seoRobots();
        $this->canonical = $m->canonical_url ?: null;
        $this->ogTitle = $m->og_title ?: null;
        $this->ogDescription = $m->og_description ?: null;
        if ($m->og_image) $this->image = media($m->og_image);
        if (isset($m->twitter_title) && $m->twitter_title) $this->twitterTitle = $m->twitter_title;
        if (isset($m->twitter_description) && $m->twitter_description) $this->twitterDescription = $m->twitter_description;

        return $this;
    }

    public function paginate($paginator): static
    {
        if (method_exists($paginator, 'previousPageUrl')) {
            $this->prev = $paginator->previousPageUrl();
            $this->next = $paginator->nextPageUrl();
            if ($paginator->currentPage() > 1) {
                $this->canonical ??= $paginator->url($paginator->currentPage());
            }
        }

        return $this;
    }

    public function allSchemas(): array
    {
        $list = $this->schemas;
        if (count($this->breadcrumbs)) {
            $list[] = [
                '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
                'itemListElement' => collect($this->breadcrumbs)->values()->map(fn ($c, $i) => array_filter([
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url'],
                ]))->all(),
            ];
        }

        return $list;
    }

    /* ---------- schema builders ---------- */
    public static function organization(): array
    {
        return array_filter([
            '@context' => 'https://schema.org', '@type' => setting('schema_org_type', 'OnlineStore'),
            'name' => setting('site_name', config('app.name')),
            'url' => url('/'),
            'logo' => setting('logo') ? media(setting('logo')) : asset('assets/img/logo-mark.svg'),
            'telephone' => setting('contact_phone'),
            'email' => setting('contact_email'),
            'address' => setting('contact_address') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('contact_address'), 'addressCountry' => 'LK'] : null,
            'sameAs' => array_values(array_filter([setting('social_facebook'), setting('social_instagram'), setting('social_tiktok'), setting('social_youtube'), setting('social_pinterest')])),
        ]);
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'WebSite',
            'name' => setting('site_name', config('app.name')), 'url' => url('/'),
            'potentialAction' => ['@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/search').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string'],
        ];
    }

    public static function product(\App\Models\Product $p): array
    {
        $currency = setting('currency_code', 'LKR');
        $availability = $p->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
        $offers = $p->type === 'variable' && $p->activeVariations()->count() > 1
            ? ['@type' => 'AggregateOffer', 'priceCurrency' => $currency, 'lowPrice' => number_format($p->price, 2, '.', ''),
                'highPrice' => number_format($p->max_price, 2, '.', ''), 'offerCount' => $p->activeVariations()->count(), 'availability' => $availability]
            : array_filter(['@type' => 'Offer', 'url' => $p->url, 'priceCurrency' => $currency,
                'price' => number_format($p->price, 2, '.', ''), 'availability' => $availability,
                'itemCondition' => 'https://schema.org/NewCondition', 'shippingDetails' => ['@type'=>'OfferShippingDetails','shippingRate'=>['@type'=>'MonetaryAmount','value'=>400,'currency'=>'LKR'],'shippingDestination'=>['@type'=>'DefinedRegion','addressCountry'=>'LK'],'deliveryTime'=>['@type'=>'ShippingDeliveryTime','handlingTime'=>['@type'=>'QuantitativeValue','minValue'=>0,'maxValue'=>1,'unitCode'=>'DAY'],'transitTime'=>['@type'=>'QuantitativeValue','minValue'=>1,'maxValue'=>4,'unitCode'=>'DAY']]], 'hasMerchantReturnPolicy' => ['@type'=>'MerchantReturnPolicy','applicableCountry'=>'LK','returnPolicyCategory'=>'https://schema.org/MerchantReturnFiniteReturnWindow','merchantReturnDays'=>3,'returnMethod'=>'https://schema.org/ReturnByMail','returnFees'=>'https://schema.org/FreeReturn'],
                'priceValidUntil' => $p->sale_ends_at?->toDateString() ?? now()->addYear()->toDateString(),
                'seller' => ['@type' => 'Organization', 'name' => setting('site_name', config('app.name'))]]);

        $schema = array_filter([
            '@context' => 'https://schema.org', '@type' => $p->schema_type ?: 'Product',
            'name' => $p->name, 'url' => $p->url,
            'image' => collect($p->allImages())->pluck('url')->all(),
            'description' => $p->seoDescription(),
            'sku' => $p->sku, 'gtin' => $p->gtin, 'mpn' => $p->mpn,
            'brand' => $p->brand ? ['@type' => 'Brand', 'name' => $p->brand->name] : null,
            'category' => $p->primaryCategory()?->name,
            'offers' => $offers,
        ]);

        if ($p->rating_count > 0) {
            $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $p->rating_avg, 'reviewCount' => $p->rating_count, 'bestRating' => 5, 'worstRating' => 1];
            $schema['review'] = $p->approvedReviews->take(5)->map(fn ($r) => [
                '@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $r->name],
                'datePublished' => $r->created_at->toDateString(), 'reviewBody' => $r->body,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5],
            ])->values()->all();
        }

        return $schema;
    }

    public static function faq(array $faqs): ?array
    {
        $faqs = array_values(array_filter($faqs, fn ($f) => ! empty($f['q']) && ! empty($f['a'])));
        if (! $faqs) return null;

        return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faqs)];
    }

    public static function itemList($products): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'ItemList',
            'itemListElement' => collect($products)->values()->map(fn ($p, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'url' => $p->url, 'name' => $p->name,
            ])->all()];
    }
}
