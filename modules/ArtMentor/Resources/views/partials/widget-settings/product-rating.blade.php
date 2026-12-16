{{--
    ویجت «امتیاز محصول» (product-rating) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    رندر: views/widgets/product-rating.blade.php (کلیدهای استایل زیر content.prStyle).
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-rating'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showCount', 'label' => 'تعداد دیدگاه‌ها'])
        <template x-if="selected.content.showCount">
            @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.countLabel', 'label' => 'واژه‌ی شمارش', 'placeholder' => 'دیدگاه', 'width' => '120px'])
        </template>
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.linkToReviews', 'label' => 'پیوند به دیدگاه‌ها'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.hideEmpty', 'label' => 'پنهان وقتی دیدگاهی نیست'])
        @include($fx . '_align_field', ['path' => 'content.align', 'label' => 'تراز', 'justifyTitle' => 'کشیده'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'prStyleStars', 'title' => 'ستاره‌ها'])
        <template x-if="activeSidebarSections.prStyleStars">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.prStyle.starColor', 'label' => 'رنگ'])
                @include($fx . '_color_field', ['path' => 'content.prStyle.emptyColor', 'label' => 'رنگ خالی'])
                @include($fx . '_size_field', ['path' => 'content.prStyle.starSize', 'label' => 'اندازه', 'units' => ['px', 'em'], 'max' => 48, 'responsive' => true])
                @include($fx . '_size_field', ['path' => 'content.prStyle.starGap', 'label' => 'فاصله ستاره‌ها', 'units' => ['px'], 'max' => 20, 'responsive' => false])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'prStyleText', 'title' => 'متن'])
        <template x-if="activeSidebarSections.prStyleText">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.prStyle.textColor', 'label' => 'رنگ'])
                @include($fx . '_typography_field', ['path' => 'content.prStyle.textTypography'])
            </div>
        </template>
    </div>
@endif
</template>
