@extends('admin.layout')
@section('title', 'SEO Audit')

@section('content')
<div class="page-head"><h1>SEO audit</h1>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="{{ route('sitemap') }}" target="_blank" class="btn btn-light btn-sm">🗺 sitemap.xml</a>
    <a href="{{ url('/robots.txt') }}" target="_blank" class="btn btn-light btn-sm">🤖 robots.txt</a>
    <a href="{{ route('feed.merchant') }}" target="_blank" class="btn btn-light btn-sm">🛍 Google Merchant feed</a>
  </div>
</div>

<div class="stats">
  <div class="stat"><small>Average SEO score</small><b style="color: {{ $avg >= 80 ? 'var(--good)' : ($avg >= 50 ? 'var(--ok)' : 'var(--bad)') }}">{{ $avg }}/100</b></div>
  <div class="stat"><small>🟢 Good (80+)</small><b>{{ $good }}</b></div>
  <div class="stat"><small>🟠 OK (50–79)</small><b>{{ $ok }}</b></div>
  <div class="stat"><small>🔴 Needs work (&lt;50)</small><b>{{ $poor }}</b></div>
</div>

<div class="card">
  <div class="card-h"><h3>Products with issues ({{ count($issues) }} of {{ $total }})</h3><span class="link-muted">Lowest scores first</span></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Score</th><th>Product</th><th>Issues</th><th></th></tr></thead>
    <tbody>
      @forelse($issues as $row)
        @php $p = $row['product']; @endphp
        <tr>
          <td><div class="score-ring sm" style="--v: {{ $p->seo_score }}; --c: {{ $p->seo_score >= 80 ? 'var(--good)' : ($p->seo_score >= 50 ? 'var(--ok)' : 'var(--bad)') }}"><span>{{ $p->seo_score }}</span></div></td>
          <td><b>{{ $p->name }}</b><div class="link-muted" style="font-size:.8rem">{{ $p->focus_keyword ? 'Keyphrase: '.$p->focus_keyword : 'No keyphrase' }}</div></td>
          <td><div style="display:flex;flex-wrap:wrap;gap:4px">@foreach($row['issues'] as $i)<span class="pill {{ str_contains($i, 'Missing') || str_contains($i, 'noindex') || str_contains($i, 'Duplicate') ? 'red' : 'orange' }}">{{ $i }}</span>@endforeach</div></td>
          <td><a href="{{ route('admin.products.edit', $p) }}#seoBox" class="btn btn-xs btn-rose">Fix</a></td>
        </tr>
      @empty<tr><td colspan="4" style="text-align:center;padding:30px">🎉 No product SEO issues found.</td></tr>@endforelse
    </tbody>
  </table></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
  <div class="card"><div class="card-h"><h3>Categories missing meta description</h3></div><div class="card-b">
    @forelse($catsMissing as $c)<a href="{{ route('admin.categories.edit', $c) }}" class="pill rose" style="margin:0 4px 6px 0">{{ $c->name }}</a>@empty<span class="link-muted">All good ✓</span>@endforelse
  </div></div>
  <div class="card"><div class="card-h"><h3>Brands missing meta description</h3></div><div class="card-b">
    @forelse($brandsMissing as $b)<a href="{{ route('admin.brands.edit', $b) }}" class="pill rose" style="margin:0 4px 6px 0">{{ $b->name }}</a>@empty<span class="link-muted">All good ✓</span>@endforelse
  </div></div>
</div>

<div class="card"><div class="card-h"><h3>Built-in technical SEO</h3></div><div class="card-b">
  <ul style="columns:2;margin:0;line-height:1.9">
    <li>Clean, keyword-rich URLs (/product/…, /category/…)</li>
    <li>Automatic XML sitemap with image tags</li>
    <li>Editable robots.txt with sitemap reference</li>
    <li>Canonical URLs + rel prev/next pagination</li>
    <li>Open Graph & Twitter cards on every page</li>
    <li>JSON-LD: Organization, WebSite + SearchAction</li>
    <li>JSON-LD: Product, Offer, AggregateRating, Review</li>
    <li>JSON-LD: BreadcrumbList, FAQPage, ItemList, BlogPosting</li>
    <li>Auto 301 redirects when slugs change</li>
    <li>Noindex on filters, search, cart & checkout</li>
    <li>Lazy-loaded images with width/height (CLS-safe)</li>
    <li>SEO-friendly image file names from product names</li>
    <li>Google Merchant Center product feed</li>
    <li>GA4, GTM, Facebook Pixel & Search Console verification</li>
  </ul>
</div></div>
@endsection
