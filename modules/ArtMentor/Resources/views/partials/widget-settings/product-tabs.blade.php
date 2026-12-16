{{--
    ویجت «زبانه‌های محصول» (product-tabs) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    توضیحات، اطلاعات تکمیلی و دیدگاه‌ها از خود محصول؛ ارسال/راهنمای اندازه/سوالات متداول از کاستومایزر
    «فروشگاه ‹ تنظیمات صفحه‌ی محصول» (فقط وقتی آن‌جا روشن و پُر است). رندر: views/widgets/product-tabs.blade.php.
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-tabs'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @foreach ([['Description', 'توضیحات'], ['Additional', 'اطلاعات تکمیلی'], ['Reviews', 'دیدگاه‌ها']] as [$tk, $tdef])
            @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.show' . $tk, 'label' => $tdef])
            <template x-if="selected.content.show{{ $tk }}">
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.' . lcfirst($tk) . 'Title', 'label' => 'عنوان زبانه', 'placeholder' => $tdef, 'width' => '170px'])
            </template>
        @endforeach
        <template x-if="selected.content.showReviews">
            <div>
                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.reviewsLimit', 'label' => 'تعداد دیدگاه‌های نمایشی', 'min' => 1, 'max' => 50, 'step' => 1, 'width' => '170px'])
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.reviewsCtaText', 'label' => 'پیام ثبت دیدگاه', 'placeholder' => 'دیدگاه خود را بنویسید…', 'width' => '170px'])
            </div>
        </template>
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showShipping', 'label' => 'ارسال و بازگشت (کاستومایزر)'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showSizeGuide', 'label' => 'راهنمای اندازه (کاستومایزر)'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showFaq', 'label' => 'سوالات متداول (کاستومایزر)'])
        @include($fx . '_align_field', ['path' => 'content.tabsAlign', 'label' => 'تراز زبانه‌ها', 'justifyTitle' => 'کشیده (هم‌عرض)'])
        {{-- ۲۰۲۶-۱۲-۰۸: زیر ۷۶۸px؛ آکاردئون (پیش‌فرض) یا همان زبانه‌ها --}}
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.mobileLayout', 'label' => 'چیدمان در موبایل', 'options' => ['accordion' => 'آکاردئون', 'tabs' => 'زبانه'], 'width' => '120px'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'ptStyleTabs', 'title' => 'زبانه‌ها'])
        <template x-if="activeSidebarSections.ptStyleTabs">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.ptStyle.tabColor', 'label' => 'رنگ'])
                @include($fx . '_color_field', ['path' => 'content.ptStyle.tabActiveColor', 'label' => 'رنگ فعال'])
                @include($fx . '_color_field', ['path' => 'content.ptStyle.indicatorColor', 'label' => 'رنگ خط فعال'])
                @include($fx . '_color_field', ['path' => 'content.ptStyle.borderColor', 'label' => 'رنگ خط زیرین'])
                @include($fx . '_typography_field', ['path' => 'content.ptStyle.tabTypography'])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'ptStylePanel', 'title' => 'محتوا'])
        <template x-if="activeSidebarSections.ptStylePanel">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.ptStyle.panelColor', 'label' => 'رنگ'])
                @include($fx . '_typography_field', ['path' => 'content.ptStyle.panelTypography'])
                @include($fx . '_size_field', ['path' => 'content.ptStyle.panelPadding', 'label' => 'فاصله از بالا', 'units' => ['px', 'em'], 'max' => 80, 'responsive' => true])
                @include($fx . '_color_field', ['path' => 'content.ptStyle.starColor', 'label' => 'رنگ ستاره‌ی دیدگاه‌ها'])
            </div>
        </template>
    </div>
@endif
</template>
