<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\Uploader;
use Illuminate\Http\Request;

class SettingController extends AdminController
{
    public const GROUPS = [
        'general' => ['site_name', 'site_tagline', 'site_description', 'currency_symbol', 'currency_code', 'contact_phone', 'contact_whatsapp',
            'contact_email', 'contact_address', 'topbar_text', 'announcement', 'footer_about', 'products_per_page', 'low_stock_threshold', 'reviews_auto_approve'],
        'seo' => ['seo_title_format', 'seo_title_separator', 'home_meta_title', 'home_meta_description', 'shop_meta_title', 'shop_meta_description',
            'blog_meta_title', 'blog_meta_description', 'schema_org_type', 'google_verification', 'bing_verification', 'google_analytics_id',
            'google_tag_manager_id', 'facebook_pixel_id', 'robots_txt', 'discourage_search', 'auto_redirects', 'home_seo_text', 'twitter_handle'],
        'shipping' => ['shipping_flat_rate', 'free_shipping_threshold', 'delivery_note', 'payment_cod_enabled', 'payment_bank_enabled',
            'payment_card_enabled', 'payment_koko_enabled', 'payment_mintpay_enabled', 'bank_details', 'order_note'],
        'social' => ['social_facebook', 'social_instagram', 'social_tiktok', 'social_youtube', 'social_pinterest'],
    ];

    private const CHECKBOXES = ['reviews_auto_approve', 'discourage_search', 'auto_redirects', 'payment_cod_enabled', 'payment_bank_enabled', 'payment_card_enabled', 'payment_koko_enabled', 'payment_mintpay_enabled'];

    public function edit(string $group = 'general')
    {
        abort_unless(isset(self::GROUPS[$group]), 404);

        return view('admin.settings', ['group' => $group]);
    }

    public function update(Request $request, string $group)
    {
        abort_unless(isset(self::GROUPS[$group]), 404);
        $request->validate(['logo_file' => 'nullable|image|max:2048', 'favicon_file' => 'nullable|image|max:1024', 'og_default_file' => 'nullable|image|max:4096']);
        $values = [];
        foreach (self::GROUPS[$group] as $key) {
            $values[$key] = in_array($key, self::CHECKBOXES) ? ($request->boolean($key) ? '1' : '0') : $request->input($key);
        }
        foreach (['logo' => 'logo_file', 'favicon' => 'favicon_file', 'og_default_image' => 'og_default_file'] as $key => $field) {
            if ($request->hasFile($field)) {
                Uploader::delete(setting($key));
                $values[$key] = Uploader::store($request->file($field), 'site', $key);
            }
        }
        Setting::put($values);

        return back()->with('success', 'Settings saved.');
    }
}
