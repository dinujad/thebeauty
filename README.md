# The Beauty — Cosmetics e-commerce (Laravel)

A full cosmetics store with a WooCommerce-style admin and built-in SEO tools. No Node build step: CSS and JS are plain files in `public/assets`, so it runs on any cPanel host.

## Logins (demo data)

| Role | URL | Email | Password |
|---|---|---|---|
| Admin | `/admin/login` | admin@thebeauty.lk | Admin@12345 |
| Customer | `/login` | customer@example.com | password |

**Change both passwords before going live.**

## Features

**Storefront:** animated hero slider, mega menu, live search suggestions, category/brand/sale/new pages, filters (brand, price, skin type, concern, stock, rating), sorting, quick view, AJAX cart drawer, wishlist, variable products (shade swatches/sizes), reviews, coupons, checkout (COD / bank transfer), customer accounts, blog, CMS pages, newsletter, WhatsApp button.

**Admin:** dashboard and sales chart, products (General / Inventory / Shipping / Linked / Attributes / Variations / Beauty info / Advanced tabs, gallery, tags, bulk actions, duplicate), categories (nested), brands, orders, reviews, coupons, customers, subscribers (CSV export), banners, pages, blog, testimonials, settings.

**SEO tools:**
- **SEO Optimizer box** on every product, category, brand, page and post:
  - focus and related keyphrases
  - live Google SERP preview (desktop and mobile)
  - title and description length meters, measured in pixels
  - title variables: `%brand% %category% %price%`
  - auto-generated SEO title, description and image alt text
  - 25+ live checks (keyword placement, density, subheadings, alt text, links, length, readability, Flesch score, product completeness) giving a 0–100 score
  - Facebook/X previews and a custom OG image
  - schema (GTIN/MPN) with a live JSON-LD preview
  - FAQ builder (FAQPage schema)
  - noindex/nofollow and canonical controls
- JSON-LD: Organization, WebSite+SearchAction, Product/Offer/AggregateRating/Review, BreadcrumbList, FAQPage, ItemList, BlogPosting
- `/sitemap.xml` (with image tags), editable `/robots.txt`, Google Merchant feed at `/feeds/google-merchant.xml`
- Automatic 301 redirects when a slug changes, plus a redirect manager
- Site-wide SEO audit (missing or duplicate meta, thin content, missing alt text or GTIN)
- Noindex on search, filtered listings, cart and checkout; canonical and rel prev/next on paginated pages
- Image file names generated from product names; lazy-loaded images with width and height set
- GA4, GTM, Facebook Pixel, and Google/Bing verification from the settings screen

## Local development

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Deploying to cPanel

1. **Database:** in cPanel → MySQL Databases, create a database and user, and grant the user all privileges.
2. **Upload:** zip the project, leaving out `node_modules` and `database/database.sqlite`, and upload it to e.g. `/home/USER/thebeauty`. Extract it **outside** `public_html`.
3. **Document root (recommended):** in cPanel → Domains, set the domain's document root to `/home/USER/thebeauty/public`.
   *If you can't change the document root:* move the contents of `public/` into `public_html/`, then in `public_html/index.php` change both `__DIR__.'/../` paths to `__DIR__.'/../thebeauty/`.
4. **.env:** copy `.env.example` to `.env` and set:
   ```
   APP_NAME="The Beauty"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.lk
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=cpaneluser_db
   DB_USERNAME=cpaneluser_user
   DB_PASSWORD=********
   SESSION_DRIVER=database
   CACHE_STORE=database
   ```
5. **Terminal** (cPanel → Terminal, or SSH; PHP 8.3+):
   ```bash
   cd ~/thebeauty
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --seed --force   # drop --seed for an empty store
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   chmod -R 775 storage bootstrap/cache public/uploads
   ```
   If the host has no Composer, run `composer install --no-dev` locally and upload the `vendor/` folder with the project.
6. **SSL:** turn on AutoSSL, then submit `https://yourdomain.lk/sitemap.xml` in Google Search Console.

Uploaded images are saved to `public/uploads`, so `storage:link` isn't needed. Back up this folder.

After changing `.env` on the server, run `php artisan config:cache` again.
