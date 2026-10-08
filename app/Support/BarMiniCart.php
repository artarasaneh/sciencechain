<?php

namespace App\Support;

/**
 * «سبد خرید کشویی» المان «فروشگاه (سبد خرید)» نوارهای سربرگ/پاورقی قالب bootstrap-classic
 * (گزینه‌ی «نمایش: کشویی»؛ پیش‌فرض همون لینک ساده‌ی قبلی).
 *
 * عمداً مستقل از ویجت «سبد خرید منو» آرت‌منتور (تصمیم کاربر: ویجت‌های آرت‌منتور دست‌نخورده،
 * این یک گزینه‌ی اضافه‌ی قالبه) — قالب باید بدون ماژول اختیاری آرت‌منتور هم کامل کار کنه.
 *
 * منبع واحد محتوای منو: رندر اولیه‌ی سایت (bs_render_topbar_element) + endpoint عمومی
 * /_bsc/mini-cart که با هر بار باز شدن منو محتوا رو تازه می‌کنه (بعد از «افزودن به سبد» با AJAX
 * کهنه نمی‌مونه) و پیش‌نمایش زنده‌ی کاستومایزر هم از همون پر می‌شه.
 */
class BarMiniCart
{
    /**
     * محتوای منوی کشویی هر نوع: cart (سبد خرید) / wishlist (علاقمندی‌ها) / compare (مقایسه)؛ '' بدون ماژول فروشگاه.
     */
    public static function html(string $kind): string
    {
        return match ($kind) {
            'wishlist' => self::wishlist(),
            'compare' => self::compare(),
            default => self::inner(),
        };
    }

    /**
     * محتوای داخل منوی کشویی سبد خرید: آیتم‌ها (تصویر، نام، تعداد × قیمت واحد)، جمع و دو دکمه؛ '' بدون ماژول فروشگاه.
     */
    public static function inner(): string
    {
        if (! function_exists('module_active') || ! module_active('shop')) {
            return '';
        }
        try {
            $cart = app(\Modules\Shop\Services\CartService::class)->getCart();
            $items = $cart->items;
            $subtotal = (int) $cart->subtotal();
        } catch (\Throwable $e) {
            $items = collect();
            $subtotal = 0;
        }

        $list = '';
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }
            $url = \Illuminate\Support\Facades\Route::has('shop.show') ? route('shop.show', $product->slug) : '#';
            $list .= '<div class="bsc-mc-item d-flex align-items-center gap-2 py-2">'
                . '<img class="bsc-mc-img" src="' . e((string) ($product->main_image_url ?? '')) . '" alt="">'
                . '<div class="bsc-mc-body">'
                . '<a class="bsc-mc-title d-block text-truncate text-decoration-none" href="' . e($url) . '">' . e((string) ($product->title ?? '')) . '</a>'
                . '<div class="bsc-mc-price small text-muted">' . (int) $item->quantity . ' × ' . number_format((int) $item->price) . ' تومان</div>'
                . '</div></div>';
        }
        if ($list === '') {
            return '<div class="bsc-mc-empty text-center text-muted py-3">سبد خرید شما خالی است</div>';
        }

        $cartUrl = \Illuminate\Support\Facades\Route::has('shop.cart.index') ? route('shop.cart.index') : '#';
        $checkoutUrl = \Illuminate\Support\Facades\Route::has('shop.checkout.address') ? route('shop.checkout.address') : $cartUrl;

        return '<div class="bsc-mc-list">' . $list . '</div>'
            . '<div class="bsc-mc-total d-flex justify-content-between fw-semibold border-top pt-2 mt-1"><span>جمع</span><span>' . number_format($subtotal) . ' تومان</span></div>'
            . '<div class="d-grid gap-2 mt-2">'
            . '<a class="btn btn-outline-primary btn-sm bsc-mc-cart-btn" href="' . e($cartUrl) . '">مشاهده سبد خرید</a>'
            . '<a class="btn btn-primary btn-sm bsc-mc-checkout-btn" href="' . e($checkoutUrl) . '">تسویه حساب</a>'
            . '</div>';
    }
    /**
     * «علاقمندی‌ها»: محصولات لیست کاربر واردشده (جدیدترین اول، حداکثر ۱۰) + «مشاهده همه»؛ مهمان ⇒ دعوت به ورود.
     */
    public static function wishlist(): string
    {
        if (! function_exists('module_active') || ! module_active('shop')) {
            return '';
        }
        if (! auth()->check()) {
            $login = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '#';

            return '<div class="bsc-mc-empty text-center text-muted py-3">برای دیدن علاقمندی‌ها وارد شوید</div>'
                . '<div class="d-grid"><a class="btn btn-primary btn-sm bsc-mc-all-btn" href="' . e($login) . '">ورود</a></div>';
        }
        try {
            $products = \Modules\Shop\Models\Wishlist::with('product')->where('user_id', auth()->id())->latest('id')->limit(10)->get()->pluck('product')->filter();
        } catch (\Throwable $e) {
            $products = collect();
        }

        return self::productList($products, 'لیست علاقمندی‌های شما خالی است', 'مشاهده همه‌ی علاقمندی‌ها', 'shop.account.wishlist');
    }

    /**
     * «مقایسه»: محصولات لیست مقایسه‌ی همین نشست (همون کلید CompareController) + «مقایسه‌ی محصولات».
     */
    public static function compare(): string
    {
        if (! function_exists('module_active') || ! module_active('shop')) {
            return '';
        }
        $ids = array_map('intval', (array) session('compare_products', []));
        try {
            $products = $ids === [] ? collect() : \Modules\Shop\Models\Product::whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids, true))->values();
        } catch (\Throwable $e) {
            $products = collect();
        }

        return self::productList($products, 'لیست مقایسه خالی است', 'مقایسه‌ی محصولات', 'shop.compare.index');
    }

    /**
     * تعداد لیست مقایسه‌ی نشست (شمارنده‌ی المان «فروشگاه (مقایسه)»).
     */
    public static function compareCount(): int
    {
        return count((array) session('compare_products', []));
    }

    /**
     * فهرست مشترک علاقمندی‌ها/مقایسه: تصویر، نام با لینک، قیمت + یک دکمه به صفحه‌ی کامل.
     *
     * @param  iterable<int, mixed>  $products
     */
    private static function productList(iterable $products, string $empty, string $buttonText, string $route): string
    {
        $list = '';
        foreach ($products as $product) {
            $url = \Illuminate\Support\Facades\Route::has('shop.show') ? route('shop.show', $product->slug) : '#';
            $list .= '<div class="bsc-mc-item d-flex align-items-center gap-2 py-2">'
                . '<img class="bsc-mc-img" src="' . e((string) ($product->main_image_url ?? '')) . '" alt="">'
                . '<div class="bsc-mc-body">'
                . '<a class="bsc-mc-title d-block text-truncate text-decoration-none" href="' . e($url) . '">' . e((string) ($product->title ?? '')) . '</a>'
                . '<div class="bsc-mc-price small text-muted">' . number_format((int) ($product->price ?? 0)) . ' تومان</div>'
                . '</div></div>';
        }
        if ($list === '') {
            return '<div class="bsc-mc-empty text-center text-muted py-3">' . e($empty) . '</div>';
        }
        $href = \Illuminate\Support\Facades\Route::has($route) ? route($route) : '#';

        return '<div class="bsc-mc-list">' . $list . '</div>'
            . '<div class="d-grid mt-2"><a class="btn btn-primary btn-sm bsc-mc-all-btn" href="' . e($href) . '">' . e($buttonText) . '</a></div>';
    }
}
