{{--
    ویجت «ویدیوی آپارات» (aparat-video) — پنل تنظیمات (قانون ۴.۷ و ۲.۱: هر فیلد یک خط، `_fx_row`).
    «لینک یا کد آپارات»: آدرس صفحه‌ی ویدیو (aparat.com/v/…)، کد امبد کامل، یا فقط شناسه‌ی ویدیو.
--}}
<template x-if="selected.widget === 'aparat-video'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.url', 'label' => 'لینک یا کد آپارات', 'width' => '190px'])
        <p style="margin:-4px 0 10px;font-size:11px;color:#94a3b8;line-height:1.7">آدرس صفحه‌ی ویدیو در آپارات (مثل aparat.com/v/abc12)، کد امبد کامل یا فقط شناسه‌ی ویدیو را بچسبانید.</p>
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.title', 'label' => 'عنوان ویدیو (دسترس‌پذیری)'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showTitle', 'label' => 'نمایش عنوان روی پخش‌کننده'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.maxWidth', 'label' => 'حداکثر عرض (px، ۰ = تمام‌عرض)', 'min' => 0])
    </div>
</template>
