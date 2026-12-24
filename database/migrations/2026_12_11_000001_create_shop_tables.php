<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** SEO columns shared by every indexable entity. */
    private function seo(Blueprint $t): void
    {
        $t->string('meta_title')->nullable();
        $t->string('meta_description', 500)->nullable();
        $t->string('focus_keyword')->nullable();
        $t->string('canonical_url')->nullable();
        $t->boolean('robots_index')->default(true);
        $t->boolean('robots_follow')->default(true);
        $t->string('og_title')->nullable();
        $t->string('og_description', 500)->nullable();
        $t->string('og_image')->nullable();
        $t->unsignedTinyInteger('seo_score')->default(0);
    }

    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_admin')->default(false)->after('password');
            $t->string('phone')->nullable()->after('email');
            $t->string('address')->nullable();
            $t->string('city')->nullable();
            $t->string('postcode')->nullable();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->string('icon')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->boolean('show_in_menu')->default(true);
            $t->boolean('is_featured')->default(false);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('logo')->nullable();
            $t->string('banner')->nullable();
            $t->text('description')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('type')->default('simple'); // simple | variable
            $t->string('status')->default('published'); // published | draft | pending
            $t->string('visibility')->default('visible'); // visible | catalog | search | hidden
            $t->boolean('is_featured')->default(false);
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->text('short_description')->nullable();
            $t->longText('description')->nullable();
            $t->longText('how_to_use')->nullable();
            $t->longText('ingredients')->nullable();
            $t->string('size')->nullable();
            $t->string('country_of_origin')->nullable();
            $t->json('skin_types')->nullable();
            $t->json('concerns')->nullable();
            $t->string('featured_image')->nullable();
            $t->string('featured_image_alt')->nullable();
            // pricing
            $t->string('sku')->nullable()->unique();
            $t->decimal('regular_price', 12, 2)->default(0);
            $t->decimal('sale_price', 12, 2)->nullable();
            $t->timestamp('sale_starts_at')->nullable();
            $t->timestamp('sale_ends_at')->nullable();
            $t->string('tax_status')->default('taxable');
            // inventory
            $t->boolean('manage_stock')->default(true);
            $t->integer('stock_quantity')->default(0);
            $t->string('stock_status')->default('instock'); // instock | outofstock | onbackorder
            $t->string('backorders')->default('no'); // no | notify | yes
            $t->integer('low_stock_threshold')->nullable();
            $t->boolean('sold_individually')->default(false);
            // shipping
            $t->decimal('weight', 8, 3)->nullable();
            $t->decimal('length', 8, 2)->nullable();
            $t->decimal('width', 8, 2)->nullable();
            $t->decimal('height', 8, 2)->nullable();
            $t->string('shipping_class')->nullable();
            // linked
            $t->json('upsell_ids')->nullable();
            $t->json('cross_sell_ids')->nullable();
            // advanced
            $t->text('purchase_note')->nullable();
            $t->integer('menu_order')->default(0);
            $t->boolean('reviews_allowed')->default(true);
            $t->string('badge')->nullable(); // e.g. "New", "Best Seller"
            // product identifiers (Google Merchant / schema)
            $t->string('gtin')->nullable();
            $t->string('mpn')->nullable();
            // extra SEO
            $this->seo($t);
            $t->string('secondary_keywords')->nullable();
            $t->string('twitter_title')->nullable();
            $t->string('twitter_description', 500)->nullable();
            $t->string('schema_type')->default('Product');
            $t->json('faqs')->nullable();
            // stats
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('total_sales')->default(0);
            $t->decimal('rating_avg', 3, 2)->default(0);
            $t->unsignedInteger('rating_count')->default(0);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'visibility']);
        });

        Schema::create('category_product', function (Blueprint $t) {
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['category_id', 'product_id']);
        });

        Schema::create('product_tag', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['product_id', 'tag_id']);
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('alt')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('product_attributes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->json('values');
            $t->boolean('visible')->default(true);
            $t->boolean('used_for_variations')->default(false);
            $t->integer('sort_order')->default(0);
        });

        Schema::create('product_variations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->json('options'); // {"Shade":"Ruby","Size":"30ml"}
            $t->string('sku')->nullable();
            $t->decimal('regular_price', 12, 2)->default(0);
            $t->decimal('sale_price', 12, 2)->nullable();
            $t->integer('stock_quantity')->nullable();
            $t->string('stock_status')->default('instock');
            $t->string('image')->nullable();
            $t->string('swatch_color', 20)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('email')->nullable();
            $t->unsignedTinyInteger('rating');
            $t->string('title')->nullable();
            $t->text('body');
            $t->boolean('is_approved')->default(false);
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('type')->default('percent'); // percent | fixed | free_shipping
            $t->decimal('amount', 12, 2)->default(0);
            $t->decimal('min_spend', 12, 2)->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status')->default('pending'); // pending|processing|shipped|completed|cancelled|refunded
            $t->string('first_name');
            $t->string('last_name')->nullable();
            $t->string('email');
            $t->string('phone');
            $t->string('address');
            $t->string('city');
            $t->string('district')->nullable();
            $t->string('postcode')->nullable();
            $t->text('notes')->nullable();
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('shipping', 12, 2)->default(0);
            $t->decimal('total', 12, 2);
            $t->string('coupon_code')->nullable();
            $t->string('payment_method')->default('cod');
            $t->string('payment_status')->default('unpaid');
            $t->text('admin_note')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('variation_id')->nullable();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->string('options')->nullable();
            $t->string('image')->nullable();
            $t->decimal('price', 12, 2);
            $t->unsignedInteger('quantity');
            $t->decimal('total', 12, 2);
        });

        Schema::create('wishlists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'product_id']);
            $t->timestamps();
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('position')->default('hero'); // hero | promo
            $t->string('title')->nullable();
            $t->string('subtitle')->nullable();
            $t->string('eyebrow')->nullable();
            $t->string('button_text')->nullable();
            $t->string('link')->nullable();
            $t->string('image');
            $t->string('mobile_image')->nullable();
            $t->string('theme', 20)->default('light');
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->longText('content')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('show_in_footer')->default(true);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('content')->nullable();
            $t->string('image')->nullable();
            $t->string('author')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('published_at')->nullable();
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path')->unique();
            $t->string('to_path');
            $t->unsignedSmallInteger('status_code')->default(301);
            $t->unsignedInteger('hits')->default(0);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->longText('value')->nullable();
        });

        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('location')->nullable();
            $t->text('body');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['testimonials', 'subscribers', 'settings', 'redirects', 'posts', 'pages', 'banners', 'wishlists',
            'order_items', 'orders', 'coupons', 'reviews', 'product_variations', 'product_attributes',
            'product_images', 'product_tag', 'category_product', 'products', 'tags', 'brands', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_admin', 'phone', 'address', 'city', 'postcode']));
    }
};
