<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0">
<channel>
  <title>{{ setting('site_name') }}</title>
  <link>{{ url('/') }}</link>
  <description>{{ setting('site_description') }}</description>
  @foreach($products as $p)
  <item>
    <g:id>{{ $p->sku ?: 'TB'.$p->id }}</g:id>
    <g:title>{{ Str::limit($p->name, 150, '') }}</g:title>
    <g:description>{{ Str::limit(trim(strip_tags($p->description ?: $p->short_description)), 4900) }}</g:description>
    <g:link>{{ $p->url }}</g:link>
    <g:image_link>{{ $p->image_url }}</g:image_link>
    @foreach($p->images->take(10) as $img)<g:additional_image_link>{{ $img->url }}</g:additional_image_link>@endforeach
    <g:availability>{{ $p->inStock() ? 'in_stock' : 'out_of_stock' }}</g:availability>
    <g:price>{{ number_format($p->compare_price ?: $p->price, 2, '.', '') }} {{ setting('currency_code', 'LKR') }}</g:price>
    @if($p->compare_price)<g:sale_price>{{ number_format($p->price, 2, '.', '') }} {{ setting('currency_code', 'LKR') }}</g:sale_price>@endif
    <g:condition>new</g:condition>
    @if($p->brand)<g:brand>{{ $p->brand->name }}</g:brand>@endif
    @if($p->gtin)<g:gtin>{{ $p->gtin }}</g:gtin>@endif
    @if($p->mpn)<g:mpn>{{ $p->mpn }}</g:mpn>@endif
    @if(! $p->gtin && ! $p->mpn)<g:identifier_exists>no</g:identifier_exists>@endif
    @if($p->primaryCategory())<g:product_type>{{ $p->primaryCategory()->name }}</g:product_type>@endif
    <g:google_product_category>Health &amp; Beauty &gt; Personal Care &gt; Cosmetics</g:google_product_category>
  </item>
  @endforeach
</channel>
</rss>
