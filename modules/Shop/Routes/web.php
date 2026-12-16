<?php

use Illuminate\Support\Facades\Route;
use Modules\Shop\Http\Controllers\Admin\BarcodeController;
use Modules\Shop\Http\Controllers\Admin\CouponController;
use Modules\Shop\Http\Controllers\Admin\ReturnRequestController as AdminReturnController;
use Modules\Shop\Http\Controllers\Admin\ReviewController as AdminReviewController;
use Modules\Shop\Http\Controllers\Front\AccountController;
use Modules\Shop\Http\Controllers\Front\LoyaltyController;
use Modules\Shop\Http\Controllers\Front\ReturnRequestController;
use Modules\Shop\Http\Controllers\Front\ReviewController;
use Modules\Shop\Http\Controllers\Front\WalletController;
use Modules\Shop\Http\Controllers\Front\WishlistController;
use Modules\Shop\Http\Controllers\Admin\AttributeController;
use Modules\Shop\Http\Controllers\Admin\OrderController as AdminOrderController;
use Modules\Shop\Http\Controllers\Admin\OfflinePaymentController;
use Modules\Shop\Http\Controllers\Admin\ProductCategoryController;
use Modules\Shop\Http\Controllers\Admin\ProductController;
use Modules\Shop\Http\Controllers\Admin\ShippingController;
use Modules\Shop\Http\Controllers\Admin\StockMovementController;
use Modules\Shop\Http\Controllers\Admin\TaxController;
use Modules\Shop\Http\Controllers\Admin\WarehouseController;
use Modules\Shop\Http\Controllers\Front\CartController;
use Modules\Shop\Http\Controllers\Front\CheckoutController;
use Modules\Shop\Http\Controllers\Front\CompareController;
use Modules\Shop\Http\Controllers\Front\OrderController as FrontOrderController;
use Modules\Shop\Http\Controllers\Front\PaymentController;
use Modules\Shop\Http\Controllers\Front\ShopController;
use Modules\Shop\Http\Controllers\Front\TrackOrderController;
use Modules\Shop\Http\Controllers\Front\WebhookController;

// ─── پنل ادمین ────────────────────────────────────────────────────────────────
Route::prefix('admin/shop')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.shop.')
    ->group(function () {

        Route::resource('products', ProductController::class);
        Route::post('products/{product}/set-main-image', [ProductController::class, 'setMainImage'])
            ->name('products.set-main-image');
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'deleteImage'])
            ->name('products.delete-image');

        Route::resource('categories', ProductCategoryController::class);
        Route::resource('brands', \Modules\Shop\Http\Controllers\Admin\BrandController::class)->except(['show']);

        // ─── ویژگی‌های محصول (Global Attributes، سبک ووکامرس) ─────────────────
        Route::prefix('attributes')->name('attributes.')->group(function () {
            Route::get('/', [AttributeController::class, 'index'])->name('index');
            Route::post('/', [AttributeController::class, 'store'])->name('store');
            Route::get('{attribute}/edit', [AttributeController::class, 'edit'])->name('edit');
            Route::patch('{attribute}', [AttributeController::class, 'update'])->name('update');
            Route::delete('{attribute}', [AttributeController::class, 'destroy'])->name('destroy');

            Route::post('{attribute}/values', [AttributeController::class, 'storeValue'])->name('values.store');
            Route::patch('{attribute}/values/{value}', [AttributeController::class, 'updateValue'])->name('values.update');
            Route::delete('{attribute}/values/{value}', [AttributeController::class, 'destroyValue'])->name('values.destroy');
        });

        // تنظیمات پرداخت (درگاه پیش‌فرض، کارت‌به‌کارت، زرین‌پال) — ۲۰۲۶-۱۲-۰۷
        Route::get('payment-settings', [\Modules\Shop\Http\Controllers\Admin\PaymentSettingsController::class, 'edit'])
            ->name('payment-settings.edit');
        Route::post('payment-settings', [\Modules\Shop\Http\Controllers\Admin\PaymentSettingsController::class, 'update'])
            ->name('payment-settings.update');

        Route::resource('coupons', CouponController::class);

        // مدیریت سفارشات — فاز ۵
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/edit', [AdminOrderController::class, 'edit'])->name('orders.edit');
        Route::patch('orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::delete('orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('orders/{order}/notes', [AdminOrderController::class, 'storeNote'])->name('orders.note');
        Route::post('orders/{order}/confirm-payment', [AdminOrderController::class, 'confirmPayment'])->name('orders.confirm-payment');
        Route::post('orders/bulk', [AdminOrderController::class, 'bulkAction'])->name('orders.bulk');

        // پرداخت کارت‌به‌کارت: فیش (روی دیسک خصوصی، فقط از این مسیر) + تأیید/رد
        Route::get('payments/{payment}/receipt', [OfflinePaymentController::class, 'receipt'])
            ->name('payments.receipt');
        Route::post('payments/{payment}/approve', [OfflinePaymentController::class, 'approve'])
            ->name('payments.approve');
        Route::post('payments/{payment}/reject', [OfflinePaymentController::class, 'reject'])
            ->name('payments.reject');

        // ─── فاز ۶: انبارداری ─────────────────────────────────────────────────
        Route::prefix('warehouses')->name('warehouses.')->group(function () {
            Route::get('/', [WarehouseController::class, 'index'])->name('index');
            Route::get('create', [WarehouseController::class, 'create'])->name('create');
            Route::post('/', [WarehouseController::class, 'store'])->name('store');
            Route::get('{warehouse}', [WarehouseController::class, 'show'])->name('show');
            Route::get('{warehouse}/edit', [WarehouseController::class, 'edit'])->name('edit');
            Route::patch('{warehouse}', [WarehouseController::class, 'update'])->name('update');
            Route::delete('{warehouse}', [WarehouseController::class, 'destroy'])->name('destroy');
            Route::get('{warehouse}/stock-report', [WarehouseController::class, 'stockReport'])->name('stock-report');
        });

        // ─── فاز ۶: جابجایی موجودی ────────────────────────────────────────────
        Route::prefix('stock')->name('stock.')->group(function () {
            Route::get('movements', [StockMovementController::class, 'index'])->name('movements');
            Route::get('movements/{movement}', [StockMovementController::class, 'show'])->name('movements.show');
            Route::get('adjust', [StockMovementController::class, 'adjustForm'])->name('adjust');
            Route::post('adjust', [StockMovementController::class, 'adjust'])->name('adjust.post');
            Route::get('restock', [StockMovementController::class, 'restockForm'])->name('restock');
            Route::post('restock', [StockMovementController::class, 'restock'])->name('restock.post');
            Route::get('transfer', [StockMovementController::class, 'transferForm'])->name('transfer');
            Route::post('transfer', [StockMovementController::class, 'transfer'])->name('transfer.post');
        });

        // ─── فاز ۶: مناطق و روش‌های ارسال ────────────────────────────────────
        Route::prefix('shipping')->name('shipping.')->group(function () {
            Route::get('zones', [ShippingController::class, 'zonesIndex'])->name('zones.index');
            Route::get('zones/create', [ShippingController::class, 'zonesCreate'])->name('zones.create');
            Route::post('zones', [ShippingController::class, 'zonesStore'])->name('zones.store');
            Route::get('zones/{zone}/edit', [ShippingController::class, 'zonesEdit'])->name('zones.edit');
            Route::patch('zones/{zone}', [ShippingController::class, 'zonesUpdate'])->name('zones.update');
            Route::delete('zones/{zone}', [ShippingController::class, 'zonesDestroy'])->name('zones.destroy');

            Route::get('methods', [ShippingController::class, 'methodsIndex'])->name('methods.index');
            Route::get('methods/create', [ShippingController::class, 'methodsCreate'])->name('methods.create');
            Route::post('methods', [ShippingController::class, 'methodsStore'])->name('methods.store');
            Route::get('methods/{method}/edit', [ShippingController::class, 'methodsEdit'])->name('methods.edit');
            Route::patch('methods/{method}', [ShippingController::class, 'methodsUpdate'])->name('methods.update');
            Route::delete('methods/{method}', [ShippingController::class, 'methodsDestroy'])->name('methods.destroy');
        });

        // ─── فاز ۶: مالیات ────────────────────────────────────────────────────
        Route::prefix('tax')->name('tax.')->group(function () {
            Route::get('/', [TaxController::class, 'index'])->name('index');
            Route::post('classes', [TaxController::class, 'storeClass'])->name('classes.store');
            Route::patch('classes/{taxClass}', [TaxController::class, 'updateClass'])->name('classes.update');
            Route::delete('classes/{taxClass}', [TaxController::class, 'destroyClass'])->name('classes.destroy');
            Route::get('classes/{taxClass}/rates', [TaxController::class, 'rates'])->name('rates');
            Route::post('classes/{taxClass}/rates', [TaxController::class, 'storeRate'])->name('rates.store');
            Route::patch('classes/{taxClass}/rates/{rate}', [TaxController::class, 'updateRate'])->name('rates.update');
            Route::delete('classes/{taxClass}/rates/{rate}', [TaxController::class, 'destroyRate'])->name('rates.destroy');
        });

        // ─── فاز ۶: بارکد و QR ────────────────────────────────────────────────
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('{product}/barcode', [BarcodeController::class, 'show'])->name('barcode');
            Route::get('{product}/barcode/download', [BarcodeController::class, 'downloadBarcode'])->name('barcode.download');
            Route::get('{product}/qr/download', [BarcodeController::class, 'downloadQr'])->name('qr.download');
        });

        // ─── فاز ۷: نظرات و مرجوعی (ادمین) ──────────────────────────────────
        Route::prefix('reviews')->name('reviews.')->group(function () {
            Route::get('/', [AdminReviewController::class, 'index'])->name('index');
            Route::get('{review}', [AdminReviewController::class, 'show'])->name('show');
            Route::post('{review}/approve', [AdminReviewController::class, 'approve'])->name('approve');
            Route::post('{review}/reject', [AdminReviewController::class, 'reject'])->name('reject');
            Route::delete('{review}', [AdminReviewController::class, 'destroy'])->name('destroy');
        });

        // ─── پرسش و پاسخ مشتریان محصولات (ادمین) ────────────────────────────
        Route::prefix('questions')->name('questions.')->group(function () {
            Route::get('/', [\Modules\Shop\Http\Controllers\Admin\QuestionController::class, 'index'])->name('index');
            Route::post('{question}/answer', [\Modules\Shop\Http\Controllers\Admin\QuestionController::class, 'answer'])->name('answer');
            Route::post('{question}/approve', [\Modules\Shop\Http\Controllers\Admin\QuestionController::class, 'approve'])->name('approve');
            Route::post('{question}/reject', [\Modules\Shop\Http\Controllers\Admin\QuestionController::class, 'reject'])->name('reject');
            Route::delete('{question}', [\Modules\Shop\Http\Controllers\Admin\QuestionController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('returns')->name('returns.')->group(function () {
            Route::get('/', [AdminReturnController::class, 'index'])->name('index');
            Route::get('{returnRequest}', [AdminReturnController::class, 'show'])->name('show');
            Route::post('{returnRequest}/approve', [AdminReturnController::class, 'approve'])->name('approve');
            Route::post('{returnRequest}/reject', [AdminReturnController::class, 'reject'])->name('reject');
            Route::post('{returnRequest}/received', [AdminReturnController::class, 'markReceived'])->name('received');
            Route::post('{returnRequest}/refund', [AdminReturnController::class, 'processRefund'])->name('refund');
        });
    });

// ─── فرانت‌اند: فروشگاه (عمومی) ─────────────────────────────────────────────
Route::middleware(['web'])
    ->name('shop.')
    ->group(function () {
        Route::get('/shop', [ShopController::class, 'index'])->name('index');

        // دسته‌بندی محصولات — پیشوند از «تنظیمات ‹ پیوندهای یکتا» (پیش‌فرض product-category)
        Route::get('/' . \App\Support\Permalinks::productCategoryBase() . '/{slug}', [ShopController::class, 'category'])->name('category');
        if (\App\Support\Permalinks::productCategoryBase() !== \App\Support\Permalinks::DEFAULT_PRODUCT_CATEGORY_BASE) {
            Route::get('/' . \App\Support\Permalinks::DEFAULT_PRODUCT_CATEGORY_BASE . '/{slug}', fn (string $slug) => redirect()->route('shop.category', $slug, 301));
        }

        // صفحه‌ی محصول: بدون پیشوند (/{slug}) — همان resolver مشترک برگه/نوشته
        // (App\Http\Controllers\Front\PermalinkController)؛ آدرس قدیمی /shop/{slug} با 301 منتقل می‌شود
        // پیشوند اختیاری محصولات از تنظیمات (پیش‌فرض خالی = /{slug})
        $productBase = \App\Support\Permalinks::productBase();
        if ($productBase !== 'shop') {
            Route::get('/shop/{slug}', fn (string $slug) => redirect()->route('shop.show', $slug, 301))->name('legacy-show');
        }
        if ($productBase === '') {
            Route::get('/{productSlug}', [\App\Http\Controllers\Front\PermalinkController::class, 'show'])->name('show')->fallback();
        } else {
            Route::get('/' . $productBase . '/{slug}', [ShopController::class, 'show'])->name('show');
        }
    });

// ─── فرانت‌اند: سبد خرید ─────────────────────────────────────────────────────
Route::prefix('cart')
    ->middleware(['web'])
    ->name('shop.cart.')
    ->group(function () {
        Route::get('/', [CartController::class, 'index'])->name('index');
        Route::post('add', [CartController::class, 'add'])->name('add');
        Route::patch('{item}/update', [CartController::class, 'update'])->name('update');
        Route::delete('{item}/remove', [CartController::class, 'remove'])->name('remove');
        Route::delete('clear', [CartController::class, 'clear'])->name('clear');
        Route::post('coupon/apply', [CartController::class, 'applyCoupon'])->name('coupon.apply');
        Route::delete('coupon/remove', [CartController::class, 'removeCoupon'])->name('coupon.remove');
        Route::get('mini', [CartController::class, 'mini'])->name('mini');
    });

// ─── فرانت‌اند: ثبت پرسش مشتری روی صفحه‌ی محصول (تأیید ادمین لازم است) ────────
Route::post('products/{product}/questions', [\Modules\Shop\Http\Controllers\Front\QuestionController::class, 'store'])
    ->middleware(['web', 'throttle:5,1'])
    ->name('shop.questions.store');

// ─── فرانت‌اند: ضربان «بینندگان زنده» صفحه‌ی محصول (تنظیم Customizer) ───────
Route::post('products/{product}/viewing', [\Modules\Shop\Http\Controllers\Front\ShopController::class, 'viewing'])
    ->middleware(['web', 'throttle:30,1'])
    ->name('shop.viewing');

// ─── فرانت‌اند: مقایسه محصولات (بدون نیاز به ورود، session-based) ───────────
Route::prefix('compare')
    ->middleware(['web'])
    ->name('shop.compare.')
    ->group(function () {
        Route::get('/', [CompareController::class, 'index'])->name('index');
        Route::post('{product}/toggle', [CompareController::class, 'toggle'])->name('toggle');
        Route::delete('{product}/remove', [CompareController::class, 'remove'])->name('remove');
        Route::delete('clear', [CompareController::class, 'clear'])->name('clear');
    });

// ─── فرانت‌اند: پیگیری سفارش (مهمان — بدون نیاز به ورود) ────────────────────
Route::prefix('track-order')
    ->middleware(['web'])
    ->name('shop.track-order.')
    ->group(function () {
        Route::get('/', [TrackOrderController::class, 'show'])->name('show');
        Route::post('/', [TrackOrderController::class, 'track'])->name('track');
    });

// ─── فرانت‌اند: تسویه‌حساب (فقط کاربران لاگین) ───────────────────────────────
Route::prefix('checkout')
    ->middleware(['web', 'auth'])
    ->name('shop.checkout.')
    ->group(function () {
        Route::get('address', [CheckoutController::class, 'stepAddress'])->name('address');
        Route::post('address', [CheckoutController::class, 'postAddress'])->name('address.post');
        Route::get('shipping', [CheckoutController::class, 'stepShipping'])->name('shipping');
        Route::post('shipping', [CheckoutController::class, 'postShipping'])->name('shipping.post');
        Route::get('coupon', [CheckoutController::class, 'stepCoupon'])->name('coupon');
        Route::post('coupon', [CheckoutController::class, 'postCoupon'])->name('coupon.post');
        Route::get('review', [CheckoutController::class, 'stepReview'])->name('review');
        Route::post('place-order', [CheckoutController::class, 'placeOrder'])->name('place-order');
    });

// ─── فرانت‌اند: پرداخت (فاز ۴) ──────────────────────────────────────────────
Route::prefix('payment')
    ->middleware(['web', 'auth'])
    ->name('shop.payment.')
    ->group(function () {
        Route::post('initiate', [PaymentController::class, 'initiate'])->name('initiate');
        Route::get('callback/{gateway}', [PaymentController::class, 'callback'])->name('callback');
        Route::get('cancel', [PaymentController::class, 'cancel'])->name('cancel');
        Route::get('success', [PaymentController::class, 'success'])->name('success');
        Route::get('failed', [PaymentController::class, 'failed'])->name('failed');
        Route::get('offline', [PaymentController::class, 'offlineForm'])->name('offline.form');
        Route::post('offline', [PaymentController::class, 'offlineStore'])->name('offline.store');
    });

// ─── فرانت‌اند: حساب کاربری (فاز ۷) ─────────────────────────────────────────
Route::prefix('account')
    ->middleware(['web', 'auth'])
    ->name('shop.account.')
    ->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::get('profile', [AccountController::class, 'profile'])->name('profile');
        Route::patch('profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::patch('profile/password', [AccountController::class, 'updatePassword'])->name('profile.password');

        Route::get('addresses', [AccountController::class, 'addresses'])->name('addresses');
        Route::post('addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
        Route::patch('addresses/{address}', [AccountController::class, 'updateAddress'])->name('addresses.update');
        Route::delete('addresses/{address}', [AccountController::class, 'destroyAddress'])->name('addresses.destroy');
        Route::post('addresses/{address}/default', [AccountController::class, 'defaultAddress'])->name('addresses.default');

        Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist');
        Route::post('wishlist/{productId}/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
        Route::delete('wishlist/{wishlist}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
        Route::post('wishlist/{wishlist}/move-to-cart', [WishlistController::class, 'moveToCart'])->name('wishlist.move');

        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews');
        Route::get('reviews/create/{product}', [ReviewController::class, 'create'])->name('reviews.create');
        Route::post('reviews/{product}', [ReviewController::class, 'store'])->name('reviews.store');
        Route::post('reviews/{review}/vote', [ReviewController::class, 'vote'])->name('reviews.vote');

        Route::get('returns', [ReturnRequestController::class, 'index'])->name('returns');
        Route::get('returns/create', [ReturnRequestController::class, 'create'])->name('returns.create');
        Route::post('returns', [ReturnRequestController::class, 'store'])->name('returns.store');
        Route::get('returns/{returnRequest}', [ReturnRequestController::class, 'show'])->name('returns.show');

        Route::get('wallet', [WalletController::class, 'index'])->name('wallet');
        Route::get('wallet/charge', [WalletController::class, 'chargeForm'])->name('wallet.charge');
        Route::post('wallet/charge', [WalletController::class, 'charge'])->name('wallet.charge.post');

        Route::get('points', [LoyaltyController::class, 'index'])->name('points');
    });

// ─── فرانت‌اند: سفارشات مشتری (فاز ۵) ───────────────────────────────────────
Route::prefix('account/orders')
    ->middleware(['web', 'auth'])
    ->name('shop.orders.')
    ->group(function () {
        Route::get('/', [FrontOrderController::class, 'index'])->name('index');
        Route::get('{order}', [FrontOrderController::class, 'show'])->name('show');
        Route::get('{order}/invoice', [FrontOrderController::class, 'invoice'])->name('invoice');
        Route::post('{order}/cancel', [FrontOrderController::class, 'cancel'])->name('cancel');
    });

// ─── Webhooks (بدون auth — امضا داخل کنترلر تایید می‌شود) ───────────────────
Route::prefix('webhooks/payment')
    ->middleware(['web'])
    ->name('shop.webhook.')
    ->group(function () {
        Route::post('{gateway}', [WebhookController::class, 'handle'])->name('handle');
    });
