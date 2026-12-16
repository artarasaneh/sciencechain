{{--
    ویجت «اطلاعات تکمیلی» (product-attributes) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    جدول ویژگی‌های محصول (+ وزن/ابعاد). رندر: views/widgets/product-attributes.blade.php (استایل زیر content.paStyle).
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-attributes'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showWeight', 'label' => 'وزن'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showDimensions', 'label' => 'ابعاد'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.striped', 'label' => 'ردیف‌های یک‌درمیان'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'paStyleTable', 'title' => 'جدول'])
        <template x-if="activeSidebarSections.paStyleTable">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.paStyle.borderColor', 'label' => 'رنگ خط‌ها'])
                @include($fx . '_color_field', ['path' => 'content.paStyle.stripeBg', 'label' => 'رنگ ردیف‌های یک‌درمیان'])
                @include($fx . '_size_field', ['path' => 'content.paStyle.cellPadding', 'label' => 'فاصله داخلی خانه‌ها', 'units' => ['px', 'em'], 'max' => 40, 'responsive' => false])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'paStyleLabel', 'title' => 'برچسب'])
        <template x-if="activeSidebarSections.paStyleLabel">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.paStyle.labelColor', 'label' => 'رنگ'])
                @include($fx . '_typography_field', ['path' => 'content.paStyle.labelTypography'])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'paStyleValue', 'title' => 'مقدار'])
        <template x-if="activeSidebarSections.paStyleValue">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.paStyle.valueColor', 'label' => 'رنگ'])
                @include($fx . '_typography_field', ['path' => 'content.paStyle.valueTypography'])
            </div>
        </template>
    </div>
@endif
</template>
