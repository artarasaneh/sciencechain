{{--
    ویجت «قیمت محصول» (product-price) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    رندر: views/widgets/product-price.blade.php (کلیدهای استایل زیر content.ppStyle).
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-price'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showCompare', 'label' => 'قیمت قبل از تخفیف'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showDiscount', 'label' => 'نشان درصد تخفیف'])
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.layout', 'label' => 'چیدمان', 'options' => ['inline' => 'کنار هم', 'stacked' => 'زیر هم'], 'width' => '120px'])
        @include($fx . '_align_field', ['path' => 'content.align', 'label' => 'تراز', 'justifyTitle' => 'کشیده'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'ppStylePrice', 'title' => 'قیمت'])
        <template x-if="activeSidebarSections.ppStylePrice">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.ppStyle.priceColor', 'label' => 'رنگ'])
                @include($fx . '_typography_field', ['path' => 'content.ppStyle.priceTypography'])
                @include($fx . '_size_field', ['path' => 'content.ppStyle.gap', 'label' => 'فاصله اجزا', 'units' => ['px'], 'max' => 40, 'responsive' => false])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'ppStyleCompare', 'title' => 'قیمت قبل از تخفیف'])
        <template x-if="activeSidebarSections.ppStyleCompare">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.ppStyle.compareColor', 'label' => 'رنگ'])
                @include($fx . '_typography_field', ['path' => 'content.ppStyle.compareTypography'])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'ppStyleBadge', 'title' => 'نشان تخفیف'])
        <template x-if="activeSidebarSections.ppStyleBadge">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.ppStyle.badgeBg', 'label' => 'رنگ پس‌زمینه'])
                @include($fx . '_color_field', ['path' => 'content.ppStyle.badgeColor', 'label' => 'رنگ متن'])
            </div>
        </template>
    </div>
@endif
</template>
