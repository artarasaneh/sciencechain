<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shop\Support\VirtualProducts;

class Cart extends Model
{
    protected $fillable = [
        'user_id', 'session_id', 'coupon_id', 'shipping_method_id', 'expires_at',
    ];

    protected $casts = ['expires_at' => 'datetime'];

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<CartItem> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->with(['product.mainImage', 'variation']);
    }

    /** تعداد کل آیتم‌ها */
    public function totalQuantity(): int
    {
        return $this->items->sum('quantity');
    }

    /** جمع قیمت بدون تخفیف */
    public function subtotal(): int
    {
        return $this->items->sum(fn ($item) => $item->price * $item->quantity);
    }

    /** مبلغ تخفیف کوپن */
    public function couponDiscount(): int
    {
        if (! $this->coupon) {
            return 0;
        }
        return $this->coupon->calculateDiscount($this->couponSubtotal());
    }

    /**
     * جمع اقلامی که کوپن سبد شاملشان می‌شود (۲۰۲۶-۱۲-۰۸).
     *
     * کوپن بی‌محدودیت ⇐ کل سبد. کوپن محدود به محصول یا دسته ⇐ فقط همان اقلام (`Coupon::eligibleProductIds()`)؛
     * پیش از این کوپن ۱۰۰٪ یک دوره کل سبد را رایگان می‌کرد.
     *
     * @return int
     */
    public function couponSubtotal(): int
    {
        if (! $this->coupon?->isRestricted()) {
            return $this->subtotal();
        }

        $eligible = $this->coupon->eligibleProductIds($this->items->pluck('product_id')->all());

        return $this->items
            ->filter(fn ($item) => in_array((int) $item->product_id, $eligible, true))
            ->sum(fn ($item) => $item->price * $item->quantity);
    }

    /** مبلغ هزینه ارسال (فاز ۶ تکمیل می‌شود) */
    public function shippingCost(): int
    {
        return 0;
    }

    /** مبلغ نهایی */
    public function total(): int
    {
        return max(0, $this->subtotal() - $this->couponDiscount() + $this->shippingCost());
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    /**
     * آیا چیزی در این سبد باید ارسال شود؟ (۲۰۲۶-۱۲-۰۸)
     *
     * false فقط وقتی همه‌ی اقلام مجازی‌اند (دانلودی، یا ادعاشده در `VirtualProducts`)؛ آن‌وقت
     * تسویه‌حساب آدرس و روش ارسال نمی‌پرسد. سبد خالی و قلمی که محصولش پاک شده true می‌دهند تا ابهام به
     * رفتار قبلی (پرسیدن آدرس) برسد، نه به رد شدن از آن.
     *
     * @return bool
     */
    public function needsShipping(): bool
    {
        if ($this->items->isEmpty()) {
            return true;
        }

        $undecided = [];
        foreach ($this->items as $item) {
            if ($item->product === null) {
                return true;
            }
            if (! $item->product->is_downloadable) {
                $undecided[] = (int) $item->product_id;
            }
        }

        return $undecided !== [] && VirtualProducts::unclaimed($undecided) !== [];
    }
}
