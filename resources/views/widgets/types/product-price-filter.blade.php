@php
    // برای type=product-price-filter هیچ content-JSON ای نیست (طبق عکس
    // ۱۵۸ مرجع کاربر، عیناً «فیلتر محصولات بر اساس امتیاز») — فقط عنوان
    // + فرم واقعی از App\Support\WidgetProductPriceFilter (RULES.md ۴.۵:
    // اگه هیچ محصول منتشرشده‌ای نباشه، چیزی رندر نمی‌شه).
    $pf = \App\Support\WidgetProductPriceFilter::build();

    $pbcClasses = ['site-footer__widget', 'footer-product-price-filter'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-price-filter">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($pf)
        {{-- فرم کمینه/بیشینه عیناً همون الگوی ماژول Aggregator برای همین
             مفهوم (price_min/price_max) — بدون اسلایدر گرافیکی چون تمِ
             فعال (bootstrap-classic) فاقد کتابخانه‌ی اسلایدره (CLAUDE.md،
             باگ‌های باز #۳؛ اضافه‌کردنش خارج از scope همین ابزارکه).
             مارک‌آپ hidden-input تودرتو عیناً همون الگوی موجودِ فرم
             «مرتب‌سازی» صفحه‌ی فروشگاه (index.blade.php) برای حفظ بقیه‌ی
             پارامترهای فیلتر فعلی. --}}
        <form method="GET" action="{{ $pf['formUrl'] }}" class="pbc-price-filter-form" data-widget-content>
            @foreach($pf['hiddenParams'] as $key => $value)
                @if(is_array($value))
                    @foreach($value as $subKey => $subValue)
                        @if(is_array($subValue))
                            @foreach($subValue as $v)
                                <input type="hidden" name="{{ $key }}[{{ $subKey }}][]" value="{{ $v }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                        @endif
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <div class="d-flex" style="gap:.5rem">
                <input type="number" name="price_min" value="{{ $pf['currentMin'] }}" placeholder="حداقل ({{ \App\Support\Price::number($pf['min']) }})" class="form-control form-control-sm" min="0">
                <input type="number" name="price_max" value="{{ $pf['currentMax'] }}" placeholder="حداکثر ({{ \App\Support\Price::number($pf['max']) }})" class="form-control form-control-sm" min="0">
            </div>
            <button type="submit" class="btn btn-primary btn-sm mt-2 w-100">اعمال فیلتر</button>
            @if($pf['active'])
                <a href="{{ $pf['clearUrl'] }}" class="d-block text-center mt-1 small">پاک کردن فیلتر قیمت</a>
            @endif
        </form>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
