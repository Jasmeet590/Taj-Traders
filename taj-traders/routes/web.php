<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\LinkPhoneController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;
use App\Services\ProductThumbnail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/* ---------------- Storefront (public) ---------------- */
Route::get('/product-thumbnails/{filename}', function (string $filename) {
    $path = ProductThumbnail::ensureExists($filename);
    abort_unless($path, 404);

    $response = Storage::disk('public')->response($path);
    if (str_starts_with($path, 'product-thumbnails/')) {
        $response->headers->set('Cache-Control', 'public, max-age=604800');
    }
    return $response;
})->where('filename', '[A-Za-z0-9_-]+\.(?:webp|jpg|jpeg|png)')->name('product-thumbnail');

Route::get('/storage/products/{filename}', function (string $filename) {
    $disk = Storage::disk('public');
    $path = 'products/'.$filename;
    abort_unless($disk->exists($path), 404);

    return $disk->response($path);
})->where('filename', '[A-Za-z0-9_-]+\.(?:webp|jpg|jpeg|png)');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search/suggestions', [ShopController::class, 'suggestions'])->middleware('throttle:60,1')->name('shop.suggestions');
Route::get('/products', [ShopController::class, 'index'])->name('shop.index');
Route::get('/products/{product}', [ShopController::class, 'show'])->name('shop.show');

/* ---------------- Cart (guest and customer) ---------------- */
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{product}', [CartController::class, 'remove'])->name('cart.remove');

/* ---------------- Customer auth ---------------- */
Route::middleware('guest:web')->group(function () {
    Route::get('/otp', [OtpController::class, 'show'])->name('otp.show');
    Route::post('/otp/send', [OtpController::class, 'send'])->middleware('throttle:5,1')->name('otp.send');
    Route::post('/otp/cancel', [OtpController::class, 'cancel'])->name('otp.cancel');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1')->name('otp.verify');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/register/phone/start', [CustomerAuthController::class, 'startPhoneVerification'])->middleware('throttle:5,1')->name('register.phone.start');
    Route::post('/register/phone/verify', [CustomerAuthController::class, 'verifyPhone'])->middleware('throttle:10,1')->name('register.phone.verify');
    Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [CustomerAuthController::class, 'logout'])->middleware('auth:web')->name('logout');

/* ---------------- Customer area (login required) ---------------- */
Route::middleware(['auth:web', 'active'])->group(function () {
    Route::get('/account/phone-otp', [LinkPhoneController::class, 'show'])->name('account.phone-otp');
    Route::post('/account/phone-otp/send', [LinkPhoneController::class, 'send'])->middleware('throttle:5,1')->name('account.phone-otp.send');
    Route::post('/account/phone-otp/verify', [LinkPhoneController::class, 'verify'])->middleware('throttle:10,1')->name('account.phone-otp.verify');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'place'])->name('checkout.place');

    Route::get('/account', [AccountController::class, 'dashboard'])->name('account.dashboard');
    Route::get('/account/profile', [AccountController::class, 'editProfile'])->name('account.profile');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::get('/account/orders/{order:order_number}', [AccountController::class, 'showOrder'])->name('orders.show');
    Route::post('/account/orders/{order:order_number}/cancel', [AccountController::class, 'cancelOrder'])->name('orders.cancel');
    Route::get('/order-confirmation/{order:order_number}', [AccountController::class, 'confirmation'])->name('orders.confirmation');
});

/* ---------------- Admin panel (separate guard) ---------------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::put('/dashboard/minimum-order', [Admin\DashboardController::class, 'updateMinimumOrder'])->name('dashboard.minimum-order');

        Route::post('/products/ai-details', [Admin\ProductController::class, 'generateDetails'])
            ->middleware('throttle:8,1')->name('products.ai-details');
        Route::patch('/products/{product}/category', [Admin\ProductController::class, 'updateCategory'])->name('products.category');
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create']);
        Route::get('/discounts', [Admin\DiscountController::class, 'index'])->name('discounts.index');
        Route::put('/discounts/sitewide', [Admin\DiscountController::class, 'updateSitewide'])->name('discounts.sitewide');
        Route::get('/discounts/create', [Admin\DiscountController::class, 'create'])->name('discounts.create');
        Route::post('/discounts', [Admin\DiscountController::class, 'store'])->name('discounts.store');
        Route::get('/discounts/{product}/edit', [Admin\DiscountController::class, 'edit'])->name('discounts.edit');
        Route::put('/discounts/{product}', [Admin\DiscountController::class, 'update'])->name('discounts.update');
        Route::delete('/discounts/{product}', [Admin\DiscountController::class, 'destroy'])->name('discounts.destroy');

        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::patch('/customers/{customer}/toggle', [Admin\CustomerController::class, 'toggle'])->name('customers.toggle');

        Route::get('/profile', [Admin\ProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');
    });
});
