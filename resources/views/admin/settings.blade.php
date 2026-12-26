@extends('admin.layout')
@section('title', 'Settings')

@section('content')
@php
  $s = fn ($k, $d = '') => old($k, \App\Models\Setting::get($k, $d));
  $titles = ['general' => 'General settings', 'seo' => 'SEO settings', 'shipping' => 'Shipping & payments', 'social' => 'Social links'];
@endphp
<div class="page-head"><h1>{{ $titles[$group] }}</h1></div>
<div class="tabs-inline">@foreach($titles as $k => $l)<a href="{{ route('admin.settings', $k) }}" class="{{ $group === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach</div>

<form method="post" action="{{ route('admin.settings.update', $group) }}" enctype="multipart/form-data" style="max-width:960px">
  @csrf
  @if($group === 'general')
    <div class="card"><div class="card-h"><h3>Store identity</h3></div><div class="card-b">
      <div class="row">
        <div class="field"><label>Store name</label><input name="site_name" value="{{ $s('site_name') }}"></div>
        <div class="field"><label>Tagline</label><input name="site_tagline" value="{{ $s('site_tagline') }}"></div>
      </div>
      <div class="field"><label>Store description (default meta description)</label><textarea name="site_description" rows="2">{{ $s('site_description') }}</textarea></div>
      <div class="row-3">
        <div class="field"><label>Logo</label>@if(setting('logo'))<img src="{{ media(setting('logo')) }}" style="max-height:40px;margin-bottom:6px" alt="">@endif<input type="file" name="logo_file" accept="image/*"></div>
        <div class="field"><label>Favicon</label>@if(setting('favicon'))<img src="{{ media(setting('favicon')) }}" style="max-height:32px;margin-bottom:6px" alt="">@endif<input type="file" name="favicon_file" accept="image/*"></div>
        <div class="field"><label>Default social share image</label>@if(setting('og_default_image'))<img src="{{ media(setting('og_default_image')) }}" style="max-height:40px;margin-bottom:6px" alt="">@endif<input type="file" name="og_default_file" accept="image/*"></div>
      </div>
      <div class="row">
        <div class="field"><label>Currency symbol</label><input name="currency_symbol" value="{{ $s('currency_symbol', 'Rs') }}"></div>
        <div class="field"><label>Currency code (ISO)</label><input name="currency_code" value="{{ $s('currency_code', 'LKR') }}"></div>
      </div>
    </div></div>
    <div class="card"><div class="card-h"><h3>Contact</h3></div><div class="card-b">
      <div class="row">
        <div class="field"><label>Hotline</label><input name="contact_phone" value="{{ $s('contact_phone') }}"></div>
        <div class="field"><label>WhatsApp number</label><input name="contact_whatsapp" value="{{ $s('contact_whatsapp') }}" placeholder="9477xxxxxxx"></div>
      </div>
      <div class="row">
        <div class="field"><label>Email</label><input name="contact_email" value="{{ $s('contact_email') }}"></div>
        <div class="field"><label>Address</label><input name="contact_address" value="{{ $s('contact_address') }}"></div>
      </div>
    </div></div>
    <div class="card"><div class="card-h"><h3>Storefront</h3></div><div class="card-b">
      <div class="field"><label>Top bar messages (separate with |)</label><input name="topbar_text" value="{{ $s('topbar_text') }}"></div>
      <div class="field"><label>Footer about text</label><textarea name="footer_about" rows="2">{{ $s('footer_about') }}</textarea></div>
      <div class="row-3">
        <div class="field"><label>Products per page</label><input type="number" name="products_per_page" value="{{ $s('products_per_page', 24) }}"></div>
        <div class="field"><label>Low stock threshold</label><input type="number" name="low_stock_threshold" value="{{ $s('low_stock_threshold', 5) }}"></div>
        <div class="field"><label>&nbsp;</label><label class="switch"><input type="checkbox" name="reviews_auto_approve" value="1" @checked($s('reviews_auto_approve') === '1')><i></i> Auto-approve reviews</label></div>
      </div>
      <input type="hidden" name="announcement" value="{{ $s('announcement') }}">
    </div></div>

  @elseif($group === 'seo')
    <div class="card"><div class="card-h"><h3>Titles & meta</h3></div><div class="card-b">
      <div class="row">
        <div class="field"><label>Default title format</label><input name="seo_title_format" value="{{ $s('seo_title_format', '%title% %sep% %sitename%') }}"><div class="hint">Variables: %title% %sep% %sitename% (products also: %brand% %category% %price%)</div></div>
        <div class="field"><label>Title separator</label><select name="seo_title_separator">@foreach(['|', '–', '-', '•', '·', '»', '/'] as $sep)<option @selected($s('seo_title_separator', '|') === $sep)>{{ $sep }}</option>@endforeach</select></div>
      </div>
      <div class="field"><label>Homepage SEO title</label><input name="home_meta_title" value="{{ $s('home_meta_title') }}" maxlength="70"></div>
      <div class="field"><label>Homepage meta description</label><textarea name="home_meta_description" rows="2" maxlength="170">{{ $s('home_meta_description') }}</textarea></div>
      <div class="row">
        <div class="field"><label>Shop page SEO title</label><input name="shop_meta_title" value="{{ $s('shop_meta_title') }}"></div>
        <div class="field"><label>Blog SEO title</label><input name="blog_meta_title" value="{{ $s('blog_meta_title') }}"></div>
      </div>
      <div class="row">
        <div class="field"><label>Shop meta description</label><textarea name="shop_meta_description" rows="2">{{ $s('shop_meta_description') }}</textarea></div>
        <div class="field"><label>Blog meta description</label><textarea name="blog_meta_description" rows="2">{{ $s('blog_meta_description') }}</textarea></div>
      </div>
      <div class="field"><label>Homepage SEO text block (HTML, shown above the newsletter)</label><textarea name="home_seo_text" rows="6" style="font-family:Consolas,monospace;font-size:.85rem">{{ $s('home_seo_text') }}</textarea></div>
    </div></div>
    <div class="card"><div class="card-h"><h3>Schema & social</h3></div><div class="card-b">
      <div class="row">
        <div class="field"><label>Organization type</label><select name="schema_org_type">@foreach(['OnlineStore', 'Store', 'HealthAndBeautyBusiness', 'Organization'] as $t)<option @selected($s('schema_org_type', 'OnlineStore') === $t)>{{ $t }}</option>@endforeach</select></div>
        <div class="field"><label>X / Twitter handle</label><input name="twitter_handle" value="{{ $s('twitter_handle') }}" placeholder="@yourstore"></div>
      </div>
    </div></div>
    <div class="card"><div class="card-h"><h3>Webmaster tools & tracking</h3></div><div class="card-b">
      <div class="row">
        <div class="field"><label>Google Search Console verification code</label><input name="google_verification" value="{{ $s('google_verification') }}" placeholder="content value only"></div>
        <div class="field"><label>Bing verification code</label><input name="bing_verification" value="{{ $s('bing_verification') }}"></div>
      </div>
      <div class="row-3">
        <div class="field"><label>Google Analytics 4 ID</label><input name="google_analytics_id" value="{{ $s('google_analytics_id') }}" placeholder="G-XXXXXXX"></div>
        <div class="field"><label>Google Tag Manager ID</label><input name="google_tag_manager_id" value="{{ $s('google_tag_manager_id') }}" placeholder="GTM-XXXX"></div>
        <div class="field"><label>Facebook Pixel ID</label><input name="facebook_pixel_id" value="{{ $s('facebook_pixel_id') }}"></div>
      </div>
    </div></div>
    <div class="card"><div class="card-h"><h3>Crawling & indexing</h3></div><div class="card-b">
      <div class="field"><label>robots.txt</label><textarea name="robots_txt" rows="9" style="font-family:Consolas,monospace;font-size:.85rem">{{ $s('robots_txt', "User-agent: *\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /wishlist\nDisallow: /search\nAllow: /") }}</textarea><div class="hint">The sitemap line is added automatically.</div></div>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="auto_redirects" value="1" @checked($s('auto_redirects', '1') === '1')><i></i> Automatically create 301 redirects when a slug changes</label><br>
      <label class="switch"><input type="checkbox" name="discourage_search" value="1" @checked($s('discourage_search') === '1')><i></i> <span style="color:var(--bad)">Discourage search engines from indexing this site (staging only!)</span></label>
    </div></div>

  @elseif($group === 'shipping')
    <div class="card"><div class="card-h"><h3>Delivery</h3></div><div class="card-b">
      <div class="row">
        <div class="field"><label>Flat delivery fee ({{ setting('currency_symbol', 'Rs') }})</label><input type="number" step="0.01" name="shipping_flat_rate" value="{{ $s('shipping_flat_rate', 400) }}"></div>
        <div class="field"><label>Free delivery over ({{ setting('currency_symbol', 'Rs') }})</label><input type="number" step="0.01" name="free_shipping_threshold" value="{{ $s('free_shipping_threshold', 10000) }}"><div class="hint">0 = disabled</div></div>
      </div>
      <div class="field"><label>Delivery note on checkout</label><input name="delivery_note" value="{{ $s('delivery_note') }}"></div>
    </div></div>
    <div class="card"><div class="card-h"><h3>Payment methods</h3></div><div class="card-b">
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="payment_cod_enabled" value="1" @checked($s('payment_cod_enabled', '1') === '1')><i></i> Cash on delivery</label><br>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="payment_bank_enabled" value="1" @checked($s('payment_bank_enabled', '1') === '1')><i></i> Direct bank transfer</label><br>
      <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="payment_card_enabled" value="1" @checked($s('payment_card_enabled', '0') === '1')><i></i> Card payment (connect a gateway such as PayHere before enabling)</label><br>
      <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="payment_koko_enabled" value="1" @checked($s('payment_koko_enabled', '1') === '1')><i></i> Koko: Buy Now Pay Later (3 instalments){{ \App\Support\KokoGateway::isConfigured() ? '' : ' (Koko keys missing)' }}</label><br>
      <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="payment_mintpay_enabled" value="1" @checked($s('payment_mintpay_enabled', '1') === '1')><i></i> Mintpay: Buy Now Pay Later (3 instalments){{ \App\Support\MintpayGateway::isConfigured() ? '' : ' (Mintpay keys missing)' }}</label>
      <div class="field"><label>Bank account details</label><textarea name="bank_details" rows="4">{{ $s('bank_details') }}</textarea></div>
      <input type="hidden" name="order_note" value="{{ $s('order_note') }}">
    </div></div>

  @else
    <div class="card"><div class="card-h"><h3>Social profiles</h3></div><div class="card-b">
      @foreach(['facebook', 'instagram', 'tiktok', 'youtube', 'pinterest'] as $n)
        <div class="field"><label>{{ ucfirst($n) }} URL</label><input type="url" name="social_{{ $n }}" value="{{ $s('social_'.$n) }}" placeholder="https://"></div>
      @endforeach
      <p class="hint">These links are also added to Organization schema (sameAs) to strengthen your brand's knowledge panel.</p>
    </div></div>
  @endif
  <button class="btn btn-rose">Save settings</button>
</form>
@endsection
