{{--
    ویجت «بازگشت به بالا» (back-to-top) — پنل تنظیمات (قانون ۴.۷، ۲.۱).
--}}
<template x-if="selected.widget === 'back-to-top'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        <div class="pb-accordion-header" @click="toggleSection('fxMain')">
            <span>دکمه</span>
            <span x-text="activeSidebarSections.fxMain ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxMain">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.size', 'label' => 'اندازه (px)', 'min' => 24])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.align', 'label' => 'تراز', 'options' => ['center' => 'وسط', 'right' => 'راست', 'left' => 'چپ']])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.bg', 'label' => 'پس‌زمینه'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.bgHover', 'label' => 'پس‌زمینه‌ی هاور'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.iconColor', 'label' => 'رنگ پیکان'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.ring', 'label' => 'حلقه‌ی پیشرفت اسکرول'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.ringColor', 'label' => 'رنگ حلقه'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.trackColor', 'label' => 'رنگ مسیر حلقه'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.line', 'label' => 'خط افقی با نور جاروبی'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.lineColor', 'label' => 'رنگ خط'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.sweepColor', 'label' => 'رنگ نور جاروبی'])
            </div>
        </template>
    </div>
</template>
