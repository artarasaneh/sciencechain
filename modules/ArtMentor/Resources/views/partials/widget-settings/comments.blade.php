{{--
    ویجت «دیدگاه‌ها» (comments) — پنل تنظیمات (قانون ۴.۷ و ۲.۱: هر فیلد یک خط،
    لیبل راست و کنترل در امتداد همان خط چپ — `_fx_row` خودش این را رعایت می‌کند).

    فیلدها دقیقاً همان چهار گروهی‌اند که کاربر انتخاب کرد (۲۰۲۶-۱۱-۱۶):
    عنوان بخش، سقف تعداد، ترتیب نمایش، نمایش آواتار و پاسخ‌ها.
    فرم ارسال عمداً کلید خاموش/روشن ندارد — تصمیم کاربر این بود که همیشه باشد.
--}}
<template x-if="selected.widget === 'comments'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showTitle', 'label' => 'نمایش سرتیتر'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.title', 'label' => 'عنوان بخش'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showCount', 'label' => 'نمایش تعداد'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.limit', 'label' => 'سقف تعداد (۰ = همه)', 'min' => 0])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.order', 'label' => 'ترتیب نمایش', 'options' => ['newest' => 'جدیدترین اول', 'oldest' => 'قدیمی‌ترین اول']])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showAvatar', 'label' => 'نمایش آواتار'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showReplies', 'label' => 'نمایش پاسخ‌ها'])
    </div>
</template>
