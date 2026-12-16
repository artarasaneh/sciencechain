{{--
    ویجت‌های «بردکرامب» (breadcrumb) و «مشخصات نوشته» (post-meta) — پنل تنظیمات (قانون ۴.۷، ۲.۱).
    هر دو سمت سرور رندر می‌شوند (رفع CLS، ۲۰۲۶-۱۱-۲۵)؛ این فیلدها فقط می‌گویند چه چیزی نمایش داده شود.
--}}
<template x-if="selected.widget === 'breadcrumb'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showCurrent', 'label' => 'نمایش عنوان صفحه‌ی جاری'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.styled', 'label' => 'ظاهر پیش‌فرض (افقی با «/»)'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.skipUrls', 'label' => 'آدرس‌های نادیده (با کاما)'])
    </div>
</template>
<template x-if="selected.widget === 'post-meta'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showAuthor', 'label' => 'نویسنده'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showCategory', 'label' => 'دسته'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showPublished', 'label' => 'تاریخ انتشار'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showUpdated', 'label' => 'تاریخ به‌روزرسانی'])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showReadingTime', 'label' => 'زمان خواندن'])
    </div>
</template>
