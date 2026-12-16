{{--
    نوار چسبان خرید موبایل (۲۰۲۶-۱۲-۰۸، Baymard) — بخشی از «افزودن به سبد خرید» روی صفحه‌ی خود محصول
    (pbRenderAddToCartInner، تنظیم «نوار خرید چسبان در موبایل» = content.stickyMobile، پیش‌فرض روشن). هر صفحه یک نوار.

    فقط زیر ۷۶۸px و فقط وقتی ردیف خرید اصلی بالای صفحه رفته است دیده می‌شود (product.js ‹ BuyBar). دکمه‌اش خودش
    چیزی به سبد نمی‌فرستد: همان دکمه‌ی اصلی را کلیک می‌کند ⇒ متغیر، تعداد، اعتبارسنجی «لطفاً … را انتخاب کنید» و
    درخواست سبد یکی است؛ متن و حالت غیرفعالِ دکمه‌ی اصلی (ناموجود، «افزوده شد ✓») هم روی نوار آینه می‌شود.
    قیمت: متغیر انتخاب‌شده؛ بی‌انتخاب و قیمت‌های متفاوت «از کمترین» (بازه‌ی کامل در عرض گوشی جا نمی‌شود).

    ورودی‌ها: $product، $variation (متغیر انتخاب‌شده یا null)، $label (متن دکمه، escapeشده)، $disabled، $btnCss (رنگ/پس‌زمینه‌ی دکمه‌ی اصلی).
--}}
@php
    $money = fn ($v) => \Modules\ArtMentor\Support\ProductTemplate::money($v);
    $vars = $product->relationLoaded('variations') ? $product->variations->where('is_active', true) : $product->variations()->where('is_active', true)->get();
    $summary = $money($product->price);
    if ($vars->isNotEmpty()) {
        $min = (int) $vars->min('price');
        $max = (int) $vars->max('price');
        $summary = $min === $max ? $money($min) : 'از ' . $money($min);
    }
    $now = $variation ? $money($variation->price) : $summary;
@endphp
<div class="pb-buybar" data-pb-buybar data-product-id="{{ (int) $product->id }}" role="region" aria-label="خرید سریع">
    <div class="pb-buybar__info">
        <span class="pb-buybar__title">{{ $product->title }}</span>
        <span class="pb-buybar__price" data-pb-buybar-price data-summary="{{ $summary }}" data-currency="{{ \Modules\ArtMentor\Support\ProductTemplate::currency() }}">{{ $now }}</span>
    </div>
    <button type="button" class="pb-buybar__btn" data-pb-buybar-btn style="{{ $btnCss }}" @disabled($disabled)><span>{!! $label !!}</span></button>{{-- $label از pbRenderAddToCartInner از قبل escape شده --}}
</div>
