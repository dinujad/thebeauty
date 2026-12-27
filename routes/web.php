<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KokoPaymentController;
use App\Http\Controllers\MintpayPaymentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

/* ---------------- One-click server setup (cPanel) ---------------- */
// Runs without the web middleware so it works before the sessions/cache tables exist.
Route::get('/setup/{token}', SetupController::class)->withoutMiddleware('web')->name('setup');

/* ---------------- Storefront ---------------- */
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/on-sale', [ShopController::class, 'sale'])->name('sale');
Route::get('/new-arrivals', [ShopController::class, 'newArrivals'])->name('new');
Route::get('/category/{slug}', [ShopController::class, 'category'])->name('category.show')->where('slug', '[a-z0-9\-]+');
Route::get('/brands', [ShopController::class, 'brands'])->name('brands');
Route::get('/brand/{slug}', [ShopController::class, 'brand'])->name('brand.show');
Route::get('/search', [ShopController::class, 'search'])->name('search');
Route::get('/search/suggest', [ShopController::class, 'suggest'])->name('search.suggest');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/product/{product}/quick-view', [ProductController::class, 'quickView'])->name('product.quick');
Route::post('/product/{product}/review', [ProductController::class, 'review'])->name('product.review')->middleware('throttle:5,1');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/coupon', [CartController::class, 'coupon'])->name('cart.coupon');
Route::post('/cart/coupon/remove', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware('throttle:10,1');
Route::get('/order/{number}/thank-you', [CheckoutController::class, 'thanks'])->name('checkout.thanks');

/* Koko: Buy Now Pay Later. The return/cancel/notify URLs run without the session so Koko's cross-site POSTs work. */
Route::get('/order/{number}/pay/koko', [KokoPaymentController::class, 'pay'])->name('koko.pay');
Route::get('/payment/koko/complete/{reference}', [KokoPaymentController::class, 'complete'])->name('koko.complete');
Route::match(['get', 'post'], '/payment/koko/return/{reference}', [KokoPaymentController::class, 'back'])->withoutMiddleware('web')->name('koko.return');
Route::match(['get', 'post'], '/payment/koko/cancel/{reference}', [KokoPaymentController::class, 'back'])->withoutMiddleware('web')->name('koko.cancel');
Route::post('/payment/koko/notify/{reference}', [KokoPaymentController::class, 'notify'])->withoutMiddleware('web')->name('koko.notify');

/* Mintpay: Buy Now Pay Later. */
Route::get('/order/{number}/pay/mintpay', [MintpayPaymentController::class, 'pay'])->name('mintpay.pay')->middleware('throttle:10,1');
Route::get('/payment/mintpay/complete/{reference}', [MintpayPaymentController::class, 'complete'])->name('mintpay.complete');
Route::match(['get', 'post'], '/payment/mintpay/return/{reference}', [MintpayPaymentController::class, 'back'])->withoutMiddleware('web')->name('mintpay.return');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/pages/{slug}', [PageController::class, 'show'])->name('page.show');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/newsletter', [PageController::class, 'subscribe'])->name('newsletter')->middleware('throttle:5,1');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/feeds/google-merchant.xml', [SeoController::class, 'merchantFeed'])->name('feed.merchant');

/* ---------------- Customer auth & account ---------------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::get('/orders/{number}', [AccountController::class, 'order'])->name('order');
    Route::post('/profile', [AccountController::class, 'update'])->name('update');
});

/* ---------------- Admin ---------------- */
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::post('products/bulk', [Admin\ProductController::class, 'bulk'])->name('products.bulk');
    Route::get('products/search', [Admin\ProductController::class, 'search'])->name('products.search');
    Route::post('products/{product}/duplicate', [Admin\ProductController::class, 'duplicate'])->name('products.duplicate');
    Route::post('slug', [Admin\ProductController::class, 'slug'])->name('slug');
    Route::post('editor-upload', [Admin\ProductController::class, 'editorUpload'])->name('editor.upload');
    Route::resource('products', Admin\ProductController::class)->except('show');

    Route::resource('categories', Admin\CategoryController::class)->except('show');
    Route::resource('brands', Admin\BrandController::class)->except('show');
    Route::resource('coupons', Admin\CouponController::class)->except('show');
    Route::resource('banners', Admin\BannerController::class)->except('show');
    Route::resource('pages', Admin\PageController::class)->except('show');
    Route::resource('posts', Admin\PostController::class)->except('show');
    Route::resource('redirects', Admin\RedirectController::class)->except('show');
    Route::resource('testimonials', Admin\TestimonialController::class)->except('show');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');

    Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::put('reviews/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('subscribers', [Admin\CustomerController::class, 'subscribers'])->name('subscribers.index');
    Route::get('subscribers/export', [Admin\CustomerController::class, 'exportSubscribers'])->name('subscribers.export');

    Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
    Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::post('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
});
