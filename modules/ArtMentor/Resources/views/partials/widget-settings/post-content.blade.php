{{--
    ویجت «محتوای نوشته» (post-content) و «نوار پیشرفت مطالعه» (reading-progress) — پنل تنظیمات (قانون ۴.۷، ۲.۱).
--}}
<template x-if="selected.widget === 'post-content'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.placeholderNote', 'label' => 'برچسب «نمونه» در ویرایشگر'])
        {{-- قالب تک‌محصول (۲۰۲۶-۱۲-۰۸): کدام متن محصول — فقط در صفحه‌ی محصول اثر دارد --}}
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.productField', 'label' => 'محتوای محصول', 'options' => ['description' => 'توضیحات کامل', 'short' => 'توضیح کوتاه'], 'width' => '130px'])
    </div>
</template>
<template x-if="selected.widget === 'reading-progress'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.height', 'label' => 'ضخامت (px)', 'min' => 1])
        @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.colorFrom', 'label' => 'رنگ شروع'])
        @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.colorTo', 'label' => 'رنگ پایان'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.target', 'label' => 'انتخابگر هدف (خالی=کل صفحه)'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.zIndex', 'label' => 'z-index'])
    </div>
</template>
