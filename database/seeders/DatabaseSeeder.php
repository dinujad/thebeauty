<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private function img(string $id, int $w = 900): string
    {
        return "https://images.unsplash.com/photo-{$id}?w={$w}&q=80&auto=format&fit=crop";
    }

    public function run(): void
    {
        Cache::flush();

        User::updateOrCreate(['email' => 'admin@thebeauty.lk'], ['name' => 'Store Admin', 'password' => 'Admin@12345'])->forceFill(['is_admin' => true])->save();
        User::updateOrCreate(['email' => 'customer@example.com'], ['name' => 'Nethmi Perera', 'password' => 'password', 'phone' => '0771234567', 'city' => 'Colombo']);

        $this->settings();
        $this->categories();
        $this->brands();
        $this->call(ProductImportSeeder::class);
        $this->content();
        Cache::flush();
    }

    private function settings(): void
    {
        Setting::put([
            'site_name' => 'The Beauty',
            'site_tagline' => 'Authentic Beauty',
            'logo' => file_exists(public_path('uploads/site/thebeauty-logo.png')) ? 'site/thebeauty-logo.png' : null,
            'site_description' => 'Shop 100% authentic skincare, makeup, haircare & fragrance online in Sri Lanka. K-beauty & UK brands, island-wide delivery and cash on delivery.',
            'currency_symbol' => 'Rs', 'currency_code' => 'LKR',
            'contact_phone' => '077 123 4567', 'contact_whatsapp' => '94771234567', 'contact_email' => 'hello@thebeauty.lk',
            'contact_address' => 'No. 25, Flower Road, Colombo 07, Sri Lanka',
            'topbar_text' => '✨ Free island-wide delivery on orders over Rs 10,000|🚚 24-hour delivery within Colombo|💯 100% authentic — imported from the UK & Korea|💵 Cash on delivery available',
            'footer_about' => 'Your trusted destination for original, authentic beauty & cosmetics — imported from the UK, Korea and beyond, delivered to your doorstep anywhere in Sri Lanka.',
            'products_per_page' => 24, 'low_stock_threshold' => 5, 'reviews_auto_approve' => '0',
            'seo_title_format' => '%title% %sep% %sitename%', 'seo_title_separator' => '|',
            'home_meta_title' => 'The Beauty | Authentic Skincare & Cosmetics Online in Sri Lanka',
            'home_meta_description' => 'Shop 100% authentic skincare, makeup & haircare from COSRX, The Ordinary, CeraVe & more. Island-wide delivery, cash on delivery & the best prices in Sri Lanka.',
            'shop_meta_title' => 'Shop All Beauty Products Online in Sri Lanka',
            'shop_meta_description' => 'Browse authentic skincare, makeup, haircare, body care and fragrance. Filter by brand, skin type and concern. Island-wide delivery & COD.',
            'schema_org_type' => 'OnlineStore', 'auto_redirects' => '1', 'discourage_search' => '0',
            'home_seo_text' => '<h2>Buy authentic beauty products online in Sri Lanka</h2><p>The Beauty is Sri Lanka\'s home for <strong>100% original skincare, makeup and haircare</strong>. We import directly from the UK, South Korea and the USA so you can shop global favourites like <a href="/brand/cosrx">COSRX</a>, <a href="/brand/the-ordinary">The Ordinary</a> and <a href="/brand/cerave">CeraVe</a> with confidence.</p><h3>Skincare for every skin type</h3><p>Whether you have oily, dry, combination or sensitive skin, explore cleansers, serums, moisturisers and <a href="/category/sunscreen">sunscreens</a> curated by our beauty advisors. Shop by concern — acne, hyperpigmentation, fine lines or dullness — and build a routine that works.</p><h3>Fast delivery & easy payments</h3><p>Enjoy 24-hour delivery within Colombo, island-wide shipping, and pay by Visa, Mastercard or cash on delivery.</p>',
            'shipping_flat_rate' => 400, 'free_shipping_threshold' => 10000,
            'delivery_note' => 'Colombo: within 24 hours · Outstation: 2–4 working days',
            'payment_cod_enabled' => '1', 'payment_bank_enabled' => '1', 'payment_card_enabled' => '0',
            'bank_details' => "Bank: Commercial Bank\nAccount name: The Beauty (Pvt) Ltd\nAccount no: 1234567890\nBranch: Colombo 07\nPlease use your order number as the reference.",
            'social_facebook' => 'https://facebook.com/', 'social_instagram' => 'https://instagram.com/', 'social_tiktok' => 'https://tiktok.com/', 'social_youtube' => 'https://youtube.com/',
        ]);
    }

    private function categories(): array
    {
        $tree = [
            ['Skincare', '1556228578-8c89e6adf883', ['Cleansers', 'Toners & Essences', 'Serums & Treatments', 'Moisturisers', 'Sunscreen', 'Face Masks', 'Eye Care']],
            ['Makeup', '1512496015851-a90fb38ba796', ['Foundation', 'Concealer', 'Powder', 'Blush', 'Mascara', 'Eyeliner', 'Eyeshadow', 'Lipstick', 'Lip Gloss', 'Lip Balm']],
            ['Hair Care', '1522337360788-8b13dee7a37e', ['Shampoo', 'Conditioner', 'Hair Treatments & Oils', 'Hair Styling']],
            ['Body Care', '1608571423902-eed4a5ad8108', ['Body Lotion', 'Body Wash', 'Hand Care', 'Deodorant']],
            ['Fragrance', '1541643600914-78b084683601', ['Women\'s Perfume', 'Men\'s Fragrance', 'Body Mist']],
            ['Men', '1503236823255-94609f598e71', ['Men\'s Skincare', 'Shaving', 'Beard Care']],
            ['Mother & Baby', '1519415510236-718bdfcd89c8', ['Baby Care', 'Mother Care']],
            ['Gift Sets', '1607602132700-068258431c6c', []],
        ];
        $imgs = ['1612817288484-6f916006741a', '1620916566398-39f1143ab7be', '1598440947619-2c35fc9aa908', '1608248597279-f99d160bfcbc', '1617897903246-719242758050', '1576426863848-c21f53c60b19', '1601049541289-9b1b7bbbfe19', '1586495777744-4413f21062fa', '1522335789203-aabd1fc54bc9', '1515377905703-c4788e51af15'];
        $out = [];
        foreach ($tree as $i => [$name, $img, $children]) {
            $parent = Category::create([
                'name' => $name, 'slug' => Str::slug($name), 'image' => $this->img($img, 400), 'sort_order' => $i, 'is_featured' => true,
                'description' => "Discover authentic {$name} products from the world's most-loved brands. Every product at The Beauty is 100% original, imported from the UK, Korea and the USA, and delivered island-wide in Sri Lanka.",
                'meta_title' => "{$name} Products Online in Sri Lanka | Authentic {$name}",
                'meta_description' => "Shop authentic {$name} online in Sri Lanka. Top brands, best prices, island-wide delivery and cash on delivery at The Beauty.",
                'focus_keyword' => strtolower($name).' sri lanka', 'seo_score' => 72,
            ]);
            $out[$name] = $parent;
            foreach ($children as $j => $child) {
                $out[$child] = Category::create([
                    'parent_id' => $parent->id, 'name' => $child, 'slug' => Str::slug(str_replace("'", '', $child)), 'sort_order' => $j,
                    'image' => $this->img($imgs[$j % count($imgs)], 400),
                    'description' => "Shop {$child} from top international brands at The Beauty.",
                    'meta_description' => "Buy {$child} online in Sri Lanka — 100% authentic brands, great prices and fast island-wide delivery.",
                ]);
            }
        }

        return $out;
    }

    private function brands(): array
    {
        $names = ['The Ordinary', 'COSRX', 'CeraVe', 'Beauty of Joseon', 'Anua', 'Garnier', 'Maybelline', "L'Oréal Paris", 'Cantu', 'Aveeno', 'St. Ives', 'Simple', 'Neutrogena', 'Bioderma', 'NYX Professional Makeup', 'Revolution Beauty', 'Vaseline', 'Some By Mi'];
        $out = [];
        foreach ($names as $i => $n) {
            $slug = Str::slug(str_replace(["'", 'é'], ['', 'e'], $n));
            $logoFile = glob(public_path("uploads/brands/{$slug}.*"))[0] ?? null;
            $out[$n] = Brand::create([
                'name' => $n, 'slug' => $slug, 'is_featured' => $i < 12,
                'logo' => $logoFile ? 'brands/'.basename($logoFile) : null,
                'description' => "{$n} is one of the world's most trusted beauty brands. Shop the full {$n} range online at The Beauty — 100% authentic, imported and delivered island-wide in Sri Lanka.",
                'meta_title' => "{$n} Sri Lanka | Shop Authentic {$n} Online",
                'meta_description' => "Buy original {$n} products in Sri Lanka at the best prices. 100% authentic, island-wide delivery and cash on delivery.",
                'focus_keyword' => strtolower($n).' sri lanka', 'seo_score' => 70,
            ]);
        }

        return $out;
    }

    private function content(): void
    {
        foreach ([
            ['title' => 'Glow with confidence – premium cosmetics, beauty essentials & self care in Sri Lanka', 'link' => '/shop', 'image' => 'banners/glow-with-confidence-cosmetics-sri-lanka.jpg'],
            ['title' => 'Discover world-class beauty brands & Christmas offer – special 25% off on selected beauty brands', 'link' => '/brands', 'image' => 'banners/beauty-brands-christmas-offer-sri-lanka.jpg'],
        ] as $i => $b) {
            Banner::create($b + ['position' => 'hero', 'theme' => 'image', 'sort_order' => $i]);
        }
        foreach ([
            ['eyebrow' => 'Pre-order', 'title' => 'Korean skincare', 'link' => '/category/skincare', 'image' => $this->img('1617897903246-719242758050', 800)],
            ['eyebrow' => "What's new", 'title' => 'Fresh arrivals', 'link' => '/new-arrivals', 'image' => $this->img('1522335789203-aabd1fc54bc9', 800)],
            ['eyebrow' => 'Clearance', 'title' => 'Up to 50% off', 'link' => '/on-sale', 'image' => $this->img('1610461888750-10bfc601b874', 800)],
        ] as $i => $b) {
            Banner::create($b + ['position' => 'promo', 'sort_order' => $i, 'button_text' => 'Shop now']);
        }

        $pages = [
            'About Us' => '<p>The Beauty was founded with one mission: to make <strong>authentic, high-quality beauty products</strong> accessible to everyone in Sri Lanka. We import directly from trusted distributors in the UK, South Korea and the USA.</p><h2>Our promise</h2><ul><li>100% original products — never fakes</li><li>Climate-controlled storage</li><li>Friendly beauty advice</li></ul>',
            'Delivery Information' => '<h2>Delivery times</h2><p>Colombo & suburbs: within 24 hours. Outstation: 2–4 working days.</p><h2>Delivery charges</h2><p>A flat fee of Rs 400 applies. Orders over Rs 10,000 ship free island-wide.</p>',
            'Returns & Refunds' => '<p>If your item arrives damaged or incorrect, contact us within 3 days of delivery and we will arrange a replacement or refund. For hygiene reasons, opened products cannot be returned.</p>',
            'Terms & Conditions' => '<p>By using this website you agree to the following terms and conditions. Prices and availability are subject to change without notice.</p>',
            'Privacy Policy' => '<p>We respect your privacy. Your personal data is used only to process orders and, with your consent, to send marketing emails.</p>',
            'FAQs' => '<h2>Are your products original?</h2><p>Yes — 100% authentic, imported directly.</p><h2>Do you offer cash on delivery?</h2><p>Yes, island-wide.</p>',
        ];
        foreach ($pages as $title => $content) {
            Page::create(['title' => $title, 'slug' => Str::slug(str_replace('&', 'and', $title)), 'content' => $content, 'meta_description' => Str::limit(strip_tags($content), 155)]);
        }

        foreach ([
            ['The Ultimate Korean Skincare Routine for Beginners', '1570172619644-dfd03ed5d881', 'korean skincare routine'],
            ['Niacinamide vs Vitamin C: Which Serum Is Right for You?', '1620916566398-39f1143ab7be', 'niacinamide vs vitamin c'],
            ['How to Choose the Right Sunscreen for Sri Lankan Weather', '1556229010-6c3f2c9ca5f8', 'best sunscreen sri lanka'],
        ] as $i => [$title, $img, $kw]) {
            Post::create([
                'title' => $title, 'slug' => Str::slug($title), 'image' => $this->img($img, 1200), 'author' => 'The Beauty Team',
                'excerpt' => "Everything you need to know about {$kw} — explained simply by our beauty advisors.",
                'content' => "<p>Looking for advice on <strong>{$kw}</strong>? You're in the right place. In this guide our beauty advisors break down everything you need to know.</p><h2>Start with the basics</h2><p>Every great routine starts with a gentle cleanser, a hydrating step and daily sunscreen. However, the right products depend on your skin type and concerns.</p><h2>Our top picks</h2><ul><li><a href=\"/product/the-ordinary-niacinamide-10-zinc-1-serum\">The Ordinary Niacinamide 10% + Zinc 1%</a></li><li><a href=\"/product/cosrx-advanced-snail-96-mucin-power-essence\">COSRX Snail 96 Mucin Essence</a></li></ul><h2>Final thoughts</h2><p>Consistency is key. Therefore, give any new product at least four weeks before judging results.</p>",
                'focus_keyword' => $kw, 'meta_description' => "Learn about {$kw} with expert tips from The Beauty Sri Lanka. Simple routines, product picks and advice for glowing skin.",
                'published_at' => now()->subDays(($i + 1) * 7), 'seo_score' => 74,
            ]);
        }

        foreach ([
            ['Nethmi Perera', 'Colombo', 'I have been ordering from The Beauty for a year — always original products and super quick delivery. My skin has never looked better!'],
            ['Sachini Fernando', 'Kandy', 'Finally a store I can trust for K-beauty in Sri Lanka. The COSRX essence arrived the next day, perfectly packed.'],
            ['Dilani Rathnayake', 'Galle', 'Love the beauty advice on WhatsApp. They helped me build a full routine for my sensitive skin.'],
            ['Hiruni Kumari', 'Negombo', 'Best prices I have found and the cash on delivery option is so convenient. Highly recommend!'],
            ['Tharushi Madushani', 'Kurunegala', 'Beautiful packaging and a free sample in every order. Feels like a treat each time 💖'],
            ['Kavindi Silva', 'Matara', 'Authentic products, fast service and great offers every week. My go-to beauty store.'],
        ] as [$n, $l, $b]) {
            Testimonial::create(['name' => $n, 'location' => $l, 'body' => $b, 'rating' => 5]);
        }

        Coupon::create(['code' => 'GLOW10', 'type' => 'percent', 'amount' => 10]);
        Coupon::create(['code' => 'WELCOME500', 'type' => 'fixed', 'amount' => 500, 'min_spend' => 5000]);
        Coupon::create(['code' => 'FREESHIP', 'type' => 'free_shipping', 'amount' => 0, 'min_spend' => 3000]);
    }
}
