<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\CartItem;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductVariation;

class CartService
{
    /** کلید داده‌ی سشن که کلید سبد مهمان را نگه می‌دارد (`sessionId()`) */
    public const GUEST_KEY = 'shop.cart_guest_key';

    /**
     * سبد خرید فعلی را برمی‌گرداند یا ایجاد می‌کند
     */
    public function getCart(): Cart
    {
        if (Auth::check()) {
            return Cart::with(['items.product.mainImage', 'items.variation', 'coupon'])
                ->firstOrCreate(
                    ['user_id' => Auth::id()],
                    ['session_id' => $this->sessionId()]
                );
        }

        return Cart::with(['items.product.mainImage', 'items.variation', 'coupon'])
            ->firstOrCreate(['session_id' => $this->sessionId(), 'user_id' => null]);
    }

    /**
     * افزودن محصول به سبد
     *
     * اگر محصول قبلاً در سبد است تعداد آن افزایش می‌یابد
     */
    public function add(int $productId, int $quantity = 1, ?int $variationId = null, array $options = []): CartItem
    {
        $cart    = $this->getCart();
        $product = Product::findOrFail($productId);

        // تعیین قیمت از تنوع یا محصول اصلی
        $price = $variationId
            ? ProductVariation::findOrFail($variationId)->price
            : $product->price;

        // بررسی موجودی
        $this->checkStock($product, $variationId, $quantity);

        // اگر آیتم مشابه وجود دارد تعداد را اضافه کن
        $existing = $cart->items()
            ->where('product_id', $productId)
            ->where('variation_id', $variationId)
            ->first();

        if ($existing) {
            $newQty = $existing->quantity + $quantity;
            $this->checkStock($product, $variationId, $newQty);
            $existing->update(['quantity' => $newQty]);
            return $existing->fresh();
        }

        return $cart->items()->create([
            'product_id'     => $productId,
            'variation_id'   => $variationId,
            'quantity'       => $quantity,
            'price'          => $price,
            'original_price' => $product->compare_price ?? $price,
            'options'        => $options,
        ]);
    }

    /**
     * حذف آیتم از سبد
     */
    public function remove(int $cartItemId): void
    {
        $cart = $this->getCart();
        $cart->items()->where('id', $cartItemId)->delete();
    }

    /**
     * به‌روزرسانی تعداد یک آیتم
     */
    public function updateQuantity(int $cartItemId, int $quantity): CartItem
    {
        $cart = $this->getCart();
        $item = $cart->items()->findOrFail($cartItemId);

        if ($quantity <= 0) {
            $item->delete();
            return $item;
        }

        $this->checkStock($item->product, $item->variation_id, $quantity);

        $item->update(['quantity' => $quantity]);

        return $item->fresh();
    }

    /**
     * خالی کردن کامل سبد
     */
    public function clear(): void
    {
        $cart = $this->getCart();
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    /**
     * ادغام سبد مهمان با سبد کاربر هنگام ورود (`Listeners\MergeGuestCartOnLogin`)
     *
     * 🐛 ۲۰۲۶-۱۲-۰۹: این متد تعریف شده بود ولی هیچ‌جا صدا زده نمی‌شد ⇒ مهمانی که
     * سبد پر کرد و در تسویه‌حساب مجبور به ورود (پیامکی یا ایمیلی) شد، بعد از ورود
     * سبد خالی می‌دید. اقلام سبد مهمان به سبد کاربر منتقل می‌شوند و سبد مهمان
     * حذف می‌شود. محصول دانلودی در ادغام هم ۱ می‌ماند (همان قاعده‌ی `add()`).
     */
    public function mergeGuestCart(int $userId): void
    {
        $sessionId = $this->sessionId();
        $guestCart = Cart::with('items.product')
            ->where('session_id', $sessionId)
            ->whereNull('user_id')
            ->first();

        if (! $guestCart) {
            return;
        }

        if ($guestCart->items->isEmpty()) {
            $guestCart->delete();   // سبد خالیِ مهمان دیگر به کاری نمی‌آید
            return;
        }

        DB::transaction(function () use ($guestCart, $userId, $sessionId) {
            $userCart = Cart::firstOrCreate(
                ['user_id' => $userId],
                ['session_id' => $sessionId]
            );

            foreach ($guestCart->items as $guestItem) {
                $existing = $userCart->items()
                    ->where('product_id', $guestItem->product_id)
                    ->where('variation_id', $guestItem->variation_id)
                    ->first();

                if ($existing) {
                    // دانلودی: همان ۱، نه ۱+۱ (دو بار پول برای یک لینک)
                    if (! $guestItem->product?->is_downloadable) {
                        $existing->increment('quantity', $guestItem->quantity);
                    }
                } else {
                    $userCart->items()->create($guestItem->only([
                        'product_id', 'variation_id', 'quantity', 'price', 'original_price', 'options',
                    ]));
                }
            }

            // کوپن را هم انتقال بده اگر سبد کاربر کوپن نداشت
            if (! $userCart->coupon_id && $guestCart->coupon_id) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $userCart->touch();
            $guestCart->delete();
        });
    }

    /**
     * اعمال کوپن تخفیف روی سبد
     *
     * @throws \RuntimeException
     */
    public function applyCoupon(string $code): Modules\Shop\Models\Coupon
    {
        // استفاده از CouponService برای validate
        $couponService = app(CouponService::class);
        $cart          = $this->getCart();
        $coupon        = $couponService->validate($code, $cart);

        $cart->update(['coupon_id' => $coupon->id]);

        return $coupon;
    }

    /**
     * حذف کوپن از سبد
     */
    public function removeCoupon(): void
    {
        $this->getCart()->update(['coupon_id' => null]);
    }

    /**
     * تعداد کل آیتم‌های سبد (برای نمایش در header)
     */
    public function count(): int
    {
        return $this->getCart()->totalQuantity();
    }

    /**
     * جمع‌بندی مالی کامل سبد
     *
     * @return array{subtotal: int, discount: int, shipping: int, total: int, coupon_code: string|null}
     */
    public function summary(): array
    {
        $cart = $this->getCart();

        return [
            'subtotal'    => $cart->subtotal(),
            'discount'    => $cart->couponDiscount(),
            'shipping'    => $cart->shippingCost(),
            'total'       => $cart->total(),
            'coupon_code' => $cart->coupon?->code,
            'items_count' => $cart->totalQuantity(),
        ];
    }

    /**
     * بررسی موجودی کافی پیش از افزودن به سبد
     *
     * @throws \RuntimeException
     */
    private function checkStock(Product $product, ?int $variationId, int $quantity): void
    {
        // وقتی یک تنوع مشخص انتخاب شده، موجودی/وضعیتِ خودِ همان تنوع ملاک است
        // — مستقل از manage_stock محصول اصلی (هر متغیر می‌تواند وضعیت خودش را
        // داشته باشد، دقیقاً مثل ووکامرس).
        if ($variationId) {
            $variation = ProductVariation::find($variationId);
            if (! $variation) {
                return;
            }

            // متغیر غیرفعال حتی اگر موجودی/وضعیتش «موجود» باشد قابل خرید نیست —
            // این همان چک سمت سرور برای مواقعی است که یک متغیر غیرفعال (مثلاً
            // چون از فروش خارج شده) با درخواست مستقیم (بدون رفتن از UI) به سبد
            // اضافه شود؛ خودِ صفحه‌ی محصول از قبل چنین متغیرهایی را اصلاً بارگذاری
            // نمی‌کند (`variations()->where('is_active', true)` در ShopController).
            if (! $variation->is_active) {
                throw new \RuntimeException('این ترکیب دیگر در دسترس نیست.');
            }

            if (! $variation->isInStock()) {
                throw new \RuntimeException('این ترکیب در حال حاضر ناموجود است.');
            }

            if ($variation->manage_stock && $variation->stock < $quantity) {
                throw new \RuntimeException(
                    "موجودی کافی نیست. حداکثر {$variation->stock} عدد در دسترس است."
                );
            }

            return;
        }

        if (! $product->manage_stock) {
            return;
        }

        if ($product->stock < $quantity) {
            throw new \RuntimeException(
                "موجودی کافی نیست. حداکثر {$product->stock} عدد در دسترس است."
            );
        }
    }

    /**
     * کلید سبد مهمان.
     *
     * 🐛 ۲۰۲۶-۱۲-۰۹: قبلاً خودِ شناسه‌ی سشن بود، ولی شناسه‌ی سشن در لحظه‌ی ورود
     * عوض می‌شود — `Auth::login()` خودش `session()->migrate(true)` می‌زند (و
     * کنترلرهای ورود `regenerate()` هم) ⇒ سبد مهمان با شناسه‌ی قبلی یتیم می‌شد.
     * *داده*‌ی سشن ولی از migrate/regenerate سالم می‌گذرد، پس کلید یک بار در خود
     * سشن نوشته می‌شود و تا خروج (invalidate) ثابت می‌ماند.
     *
     * بار اول همان شناسه‌ی فعلی سشن است تا سبدهای مهمانی که پیش از این تغییر
     * ساخته شده‌اند (کلیدشان شناسه‌ی سشن است) گم نشوند.
     */
    private function sessionId(): string
    {
        $key = Session::get(self::GUEST_KEY);

        if (! is_string($key) || $key === '') {
            $key = Session::getId();
            Session::put(self::GUEST_KEY, $key);
        }

        return $key;
    }
}
