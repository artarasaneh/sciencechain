{{--
    ویجت «موجودی محصول» (product-stock) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    رندر: views/widgets/product-stock.blade.php (کلیدهای استایل زیر content.psStyle). «{n}» در متن رو به اتمام = تعداد.
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-stock'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.inText', 'label' => 'متن موجود', 'placeholder' => 'موجود در انبار', 'width' => '170px'])
        @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.lowText', 'label' => 'متن رو به اتمام', 'placeholder' => 'تنها {n} عدد باقی مانده', 'width' => '170px'])
        @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.outText', 'label' => 'متن ناموجود', 'placeholder' => 'ناموجود', 'width' => '170px'])
        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.lowThreshold', 'label' => 'آستانه‌ی رو به اتمام', 'min' => 0, 'max' => 1000, 'step' => 1, 'width' => '170px'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showQuantity', 'label' => 'نمایش تعداد موجودی'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showIcon', 'label' => 'نقطه‌ی وضعیت'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'psStyleText', 'title' => 'متن'])
        <template x-if="activeSidebarSections.psStyleText">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.psStyle.inColor', 'label' => 'رنگ موجود'])
                @include($fx . '_color_field', ['path' => 'content.psStyle.lowColor', 'label' => 'رنگ رو به اتمام'])
                @include($fx . '_color_field', ['path' => 'content.psStyle.outColor', 'label' => 'رنگ ناموجود'])
                @include($fx . '_typography_field', ['path' => 'content.psStyle.typography'])
            </div>
        </template>
    </div>
@endif
</template>
