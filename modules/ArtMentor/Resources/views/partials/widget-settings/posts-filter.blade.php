{{--
    ویجت «نوشته‌ها» ‹ فیلتر دسته‌ها + جستجو + نوشته‌ی ویژه + دکمه‌ی «بیشتر» (۲۰۲۶-۱۱-۰۷، تصمیم کاربر).
    رندر: pbPostsFilterWrap()/pbPostItemAttrs() در _render_functions.blade.php؛ runtime: [data-pb-postfilter].
--}}
<div style="margin-top:10px;border-top:1px solid #f1f5f9;padding-top:10px">
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.relatedToCurrent', 'label' => 'مرتبط با نوشته‌ی جاری (قالب تک‌نوشته)'])
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.currentArchive', 'label' => 'نوشته‌های دسته‌ی جاری (قالب بایگانی)'])
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.filterBar', 'label' => 'فیلتر دسته‌ها'])
    <template x-if="selected.content.filterBar">
        <div>@include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.filterAllLabel', 'label' => 'برچسب «همه»'])</div>
    </template>
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.searchBox', 'label' => 'کادر جستجو'])
    <template x-if="selected.content.searchBox">
        <div>@include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.searchPlaceholder', 'label' => 'متن کادر جستجو'])</div>
    </template>
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.featuredFirst', 'label' => 'اولین نوشته ویژه'])
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.clientPerPage', 'label' => 'دکمه «بیشتر» هر بار (۰=خاموش)', 'min' => 0])
    <template x-if="selected.content.clientPerPage > 0">
        <div>@include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.moreText', 'label' => 'متن دکمه «بیشتر»'])</div>
    </template>
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.emptyText', 'label' => 'پیام نبود نتیجه'])
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.cardTilt', 'label' => 'کج‌شدن کارت + بازتاب نور'])
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.cardEntrance', 'label' => 'انیمیشن ورود کارت‌ها', 'options' => ['' => 'بدون', 'softReveal' => 'ظهور نرم', 'riseIn' => 'برخاستن سه‌بعدی', 'fadeInUp' => 'ظاهر شدن از پایین']])
</div>
