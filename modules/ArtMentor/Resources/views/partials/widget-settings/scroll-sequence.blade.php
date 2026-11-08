{{--
    ویجت «سکانس اسکرول» (scroll-sequence). مسیر فریم‌ها: نشانی فایل‌ها با {i} به‌جای شماره
    (مثلاً /storage/seq/Wom_{i}.webp) — {i} با «تعداد رقم» صفرپر می‌شود.
    پنل تنظیمات (قانون ۴.۷ — فایل مستقل؛ قانون ۲.۱ — همه‌ی فیلدها تک‌خطی). هر تغییر فوراً در
    پیش‌نمایش کانواس (renderWidgetHTML) دیده می‌شود؛ حرکت وابسته به اسکرول فقط روی سایت.
--}}
<template x-if="selected.widget === 'scroll-sequence'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        <div class="pb-accordion-header" @click="toggleSection('fxMedia')">
            <span>فریم‌ها</span>
            <span x-text="activeSidebarSections.fxMedia ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxMedia">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.frames', 'label' => 'تعداد فریم', 'min' => 1])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.pathDesktop', 'label' => 'مسیر فریم‌های دسکتاپ'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.pathMobile', 'label' => 'مسیر فریم‌های موبایل'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.padDigits', 'label' => 'تعداد رقم شماره', 'min' => 1, 'max' => 6])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.startIndex', 'label' => 'شماره‌ی اولین فریم', 'min' => 0])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxLayout')">
            <span>طرح‌بندی</span>
            <span x-text="activeSidebarSections.fxLayout ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxLayout">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.height', 'label' => 'طول اسکرول دسکتاپ (vh)', 'min' => 100])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.heightMobile', 'label' => 'طول اسکرول موبایل (vh)', 'min' => 100])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.focusX', 'label' => 'نقطه‌ی کانونی افقی (٪)', 'min' => 0, 'max' => 100])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.focusY', 'label' => 'نقطه‌ی کانونی عمودی (٪)', 'min' => 0, 'max' => 100])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.smoothing', 'label' => 'نرمی حرکت (۱ تا ۱۰۰)', 'min' => 1, 'max' => 100])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.bgColor', 'label' => 'رنگ پس‌زمینه'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.grain', 'label' => 'نویز فیلمی'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.grainOpacity', 'label' => 'شدت نویز (٪)', 'min' => 0, 'max' => 100])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxHint')">
            <span>راهنمای اسکرول</span>
            <span x-text="activeSidebarSections.fxHint ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxHint">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.hint', 'label' => 'نمایش راهنما'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.hintText', 'label' => 'متن راهنما'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.hintColor', 'label' => 'رنگ راهنما'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxLoader')">
            <span>لودر</span>
            <span x-text="activeSidebarSections.fxLoader ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxLoader">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.loader', 'label' => 'نمایش لودر'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.loaderText', 'label' => 'متن لودر'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.loaderBg', 'label' => 'پس‌زمینه‌ی لودر'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.loaderColor', 'label' => 'رنگ لودر'])
            </div>
        </template>
    </div>
</template>
