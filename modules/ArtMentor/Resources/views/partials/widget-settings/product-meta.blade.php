{{--
    ویجت «متای محصول» (product-meta) — پنل تنظیمات (قانون ۴.۷، ۲.۱). $tab: content | style.
    هر ردیف: کلید نمایش + (وقتی روشن است) برچسب دلخواه. رندر: views/widgets/product-meta.blade.php (استایل زیر content.pmStyle).
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<template x-if="selected.type === 'widget' && selected.widget === 'product-meta'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @foreach ([['Sku', 'شناسه‌ی کالا (SKU)', 'شناسه‌ی کالا'], ['Categories', 'دسته‌ها', 'دسته'], ['Tags', 'برچسب‌ها', 'برچسب'], ['Brand', 'برند', 'برند']] as [$mk, $mlabel, $mdef])
            @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.show' . $mk, 'label' => $mlabel])
            <template x-if="selected.content.show{{ $mk }}">
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.' . lcfirst($mk) . 'Label', 'label' => 'برچسب', 'placeholder' => $mdef, 'width' => '170px'])
            </template>
        @endforeach
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.layout', 'label' => 'چیدمان', 'options' => ['stacked' => 'زیر هم', 'inline' => 'کنار هم'], 'width' => '170px'])
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'pmStyleText', 'title' => 'متن'])
        <template x-if="activeSidebarSections.pmStyleText">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.pmStyle.labelColor', 'label' => 'رنگ برچسب'])
                @include($fx . '_color_field', ['path' => 'content.pmStyle.valueColor', 'label' => 'رنگ مقدار'])
                @include($fx . '_color_field', ['path' => 'content.pmStyle.linkColor', 'label' => 'رنگ پیوند'])
                @include($fx . '_color_field', ['path' => 'content.pmStyle.dividerColor', 'label' => 'رنگ جداکننده'])
                @include($fx . '_size_field', ['path' => 'content.pmStyle.gap', 'label' => 'فاصله ردیف‌ها', 'units' => ['px'], 'max' => 40, 'responsive' => false])
                @include($fx . '_typography_field', ['path' => 'content.pmStyle.typography'])
            </div>
        </template>
    </div>
@endif
</template>
