{{--
    ویجت «کره‌ی نقطه‌ای» (dot-globe).
    پنل تنظیمات (قانون ۴.۷ — فایل مستقل؛ قانون ۲.۱ — همه‌ی فیلدها تک‌خطی). هر تغییر فوراً در
    پیش‌نمایش کانواس (renderWidgetHTML) دیده می‌شود؛ حرکت وابسته به اسکرول فقط روی سایت.
--}}
<template x-if="selected.widget === 'dot-globe'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        <div class="pb-accordion-header" @click="toggleSection('fxMain')">
            <span>کره</span>
            <span x-text="activeSidebarSections.fxMain ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxMain">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.dots', 'label' => 'تعداد نقاط', 'min' => 50, 'max' => 4000])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.arcs', 'label' => 'تعداد قوس‌ها', 'min' => 0, 'max' => 40])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.speed', 'label' => 'سرعت چرخش', 'min' => 0, 'max' => 200])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.draggable', 'label' => 'چرخاندن با ماوس'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxLayout')">
            <span>طرح‌بندی</span>
            <span x-text="activeSidebarSections.fxLayout ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxLayout">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.size', 'label' => 'اندازه دسکتاپ (px)', 'min' => 80])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.sizeMobile', 'label' => 'اندازه موبایل/تبلت (px)', 'min' => 80])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.align', 'label' => 'تراز', 'options' => ['center' => 'وسط', 'right' => 'راست', 'left' => 'چپ']])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxColors')">
            <span>رنگ‌ها</span>
            <span x-text="activeSidebarSections.fxColors ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxColors">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.dotColor', 'label' => 'رنگ نقاط'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.arcColor', 'label' => 'رنگ قوس‌ها'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.particleColor', 'label' => 'رنگ ذره‌ی متحرک'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.glowColor', 'label' => 'رنگ هاله'])
            </div>
        </template>
    </div>
</template>
