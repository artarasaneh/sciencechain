{{--
    ویجت «سوییچر زبان» — پنل تنظیمات (قانون ۴.۷، ۲.۱).
    فهرست زبان‌ها از «چندزبانگی ‹ زبان‌ها» می‌آید؛ اینجا فقط شکل نمایش تعیین می‌شود.
--}}
<template x-if="selected.widget === 'language-switcher'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.style', 'label' => 'شکل نمایش', 'options' => ['inline' => 'ردیفی', 'dropdown' => 'کشویی']])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.labelMode', 'label' => 'متن هر زبان', 'options' => ['native' => 'نام بومی', 'code' => 'کد زبان']])
        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showFlag', 'label' => 'نمایش پرچم'])
    </div>
</template>
