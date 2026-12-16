{{--
    ویجت «تصاویر محصول» (product-images) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    رندر: views/widgets/product-images.blade.php (کلیدهای استایل زیر content.pimgStyle).
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-images'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.thumbsPosition', 'label' => 'تصاویر کوچک', 'options' => ['bottom' => 'پایین', 'side' => 'کنار', 'none' => 'بدون'], 'width' => '120px'])
        <template x-if="selected.content.thumbsPosition !== 'none'">
            <div class="pb-field">
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <div style="display:flex;align-items:center;gap:4px">
                        <label class="pb-label" style="margin:0">ستون‌های تصاویر کوچک</label>
                        @include($fx . '_bp_switch')
                    </div>
                    <input type="number" class="pb-input" min="2" max="8" style="width:120px"
                           :value="getResponsiveField(selected, 'content.thumbsColumns')"
                           @input="setResponsiveField(selected, 'content.thumbsColumns', $event.target.value === '' ? null : Math.max(2, Math.min(8, +$event.target.value)))">
                </div>
            </div>
        </template>
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.imageRatio', 'label' => 'نسبت تصویر', 'options' => ['main' => 'تصویر اصلی', '1/1' => '۱:۱ (مربع)', '4/5' => '۴:۵', '3/4' => '۳:۴', '4/3' => '۴:۳', 'auto' => 'هر تصویر جدا'], 'width' => '120px'])
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.imageFit', 'label' => 'جای‌گیری تصویر', 'options' => ['cover' => 'پر کردن قاب', 'contain' => 'تصویر کامل'], 'width' => '120px'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showArrows', 'label' => 'فلش‌های قبلی/بعدی'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.zoom', 'label' => 'بزرگ‌نمایی با نشانگر'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.lightbox', 'label' => 'نمایش تمام‌صفحه با کلیک'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showBadge', 'label' => 'نشان درصد تخفیف'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'pimgStyleImage', 'title' => 'تصویر اصلی'])
        <template x-if="activeSidebarSections.pimgStyleImage">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => 'content.pimgStyle.radius', 'label' => 'انحنای گوشه', 'units' => ['px', '%'], 'max' => 50, 'responsive' => false])
                @include($fx . '_size_field', ['path' => 'content.pimgStyle.gap', 'label' => 'فاصله تا تصاویر کوچک', 'units' => ['px'], 'max' => 40, 'responsive' => false])
                @include($fx . '_color_field', ['path' => 'content.pimgStyle.stageBg', 'label' => 'رنگ پس‌زمینه'])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'pimgStyleThumbs', 'title' => 'تصاویر کوچک'])
        <template x-if="activeSidebarSections.pimgStyleThumbs">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => 'content.pimgStyle.thumbRadius', 'label' => 'انحنای گوشه', 'units' => ['px', '%'], 'max' => 50, 'responsive' => false])
                @include($fx . '_color_field', ['path' => 'content.pimgStyle.thumbBorder', 'label' => 'رنگ کادر'])
                @include($fx . '_color_field', ['path' => 'content.pimgStyle.thumbActive', 'label' => 'رنگ کادر فعال'])
            </div>
        </template>
        @include($fx . '_product_acc', ['key' => 'pimgStyleBadge', 'title' => 'نشان تخفیف'])
        <template x-if="activeSidebarSections.pimgStyleBadge">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.pimgStyle.badgeBg', 'label' => 'رنگ پس‌زمینه'])
                @include($fx . '_color_field', ['path' => 'content.pimgStyle.badgeColor', 'label' => 'رنگ متن'])
            </div>
        </template>
    </div>
@endif
</template>
