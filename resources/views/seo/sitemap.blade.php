<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url><loc>{{ url('/') }}</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
  <url><loc>{{ route('shop') }}</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
  <url><loc>{{ route('sale') }}</loc><changefreq>daily</changefreq><priority>0.8</priority></url>
  <url><loc>{{ route('new') }}</loc><changefreq>daily</changefreq><priority>0.8</priority></url>
  <url><loc>{{ route('brands') }}</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>
  <url><loc>{{ route('blog') }}</loc><changefreq>weekly</changefreq><priority>0.6</priority></url>
  @foreach($categories as $c)
  <url><loc>{{ route('category.show', $c->slug) }}</loc><lastmod>{{ $c->updated_at->toAtomString() }}</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>
  @endforeach
  @foreach($brands as $b)
  <url><loc>{{ route('brand.show', $b->slug) }}</loc><lastmod>{{ $b->updated_at->toAtomString() }}</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>
  @endforeach
  @foreach($products as $p)
  <url>
    <loc>{{ route('product.show', $p->slug) }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod><changefreq>weekly</changefreq><priority>0.9</priority>
    @if($p->featured_image)<image:image><image:loc>{{ $p->image_url }}</image:loc><image:title>{{ $p->image_alt }}</image:title></image:image>@endif
    @foreach($p->images->take(5) as $img)<image:image><image:loc>{{ $img->url }}</image:loc>@if($img->alt)<image:title>{{ $img->alt }}</image:title>@endif</image:image>@endforeach
  </url>
  @endforeach
  @foreach($pages as $pg)
  <url><loc>{{ route('page.show', $pg->slug) }}</loc><lastmod>{{ $pg->updated_at->toAtomString() }}</lastmod><priority>0.4</priority></url>
  @endforeach
  @foreach($posts as $post)
  <url><loc>{{ route('blog.show', $post->slug) }}</loc><lastmod>{{ $post->updated_at->toAtomString() }}</lastmod><priority>0.6</priority>@if($post->image)<image:image><image:loc>{{ media($post->image) }}</image:loc></image:image>@endif</url>
  @endforeach
</urlset>
