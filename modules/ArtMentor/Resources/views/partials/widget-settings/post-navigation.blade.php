{{--
    ویجت «ناوبری نوشته» (post-navigation) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹). $tab: content | style.
    رندر: views/widgets/post-navigation.blade.php (کلیدهای استایل زیر content.pnStyle؛ رنگ خالی = رنگ قالب).
    پیش‌فرض‌ها: js/widgets/post-navigation.js — منطق قبلی/بعدی: Support\PostNavigation
--}}
@php
    $fx = 'artmentor::partials.widget-settings.';
    $pnW = '150px';
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'post-navigation'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showLabel', 'label' => 'برچسب'])
        <template x-if="selected.content.showLabel">
            <div>
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.prevLabel', 'label' => 'برچسب قبلی', 'placeholder' => 'قبلی', 'width' => $pnW])
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.nextLabel', 'label' => 'برچسب بعدی', 'placeholder' => 'بعد', 'width' => $pnW])
            </div>
        </template>
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showArrow', 'label' => 'پیکان‌ها'])
        <template x-if="selected.content.showArrow">
            {{-- دو انتخاب‌گر آیکون مثل المنتور (Previous/Next Icon)؛ فقط FA Free ⇒ روی سایت هم فونتش هست. خالی = بدون پیکان آن سمت --}}
            <div>
                @foreach ([['prevIcon', 'آیکون قبلی'], ['nextIcon', 'آیکون بعدی']] as [$k, $l])
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">{{ $l }}</label>
                            <span style="display:flex;align-items:center;gap:4px">
                                <button type="button" class="pb-nested-icon-btn" title="انتخاب آیکون" @click="openIconPicker(cls => { selected.content.{{ $k }} = cls; isDirty = true })">
                                    <i :class="selected.content.{{ $k }} || 'ti ti-photo-plus'" aria-hidden="true"></i>
                                </button>
                                <template x-if="selected.content.{{ $k }}">
                                    <button type="button" class="pb-nested-item__btn" title="بدون آیکون" @click="selected.content.{{ $k }} = ''; isDirty = true"><i class="ti ti-x" aria-hidden="true"></i></button>
                                </template>
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </template>
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showTitle', 'label' => 'عنوان مطلب'])
        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showBorders', 'label' => 'کادرها'])
        {{-- المنتور: «In same Term» (ترجمه‌ی فارسی رسمی‌اش «در همین مدت» غلط است ⇒ «در همان طبقه‌بندی») --}}
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.sameTerm', 'label' => 'در همان طبقه‌بندی', 'width' => $pnW, 'options' => ['' => 'خیر', 'category' => 'دسته‌بندی', 'tag' => 'برچسب']])
        <p style="margin:-4px 0 10px;font-size:11px;color:#94a3b8;line-height:1.7">قبلی و بعدی فقط از میان مطالبی انتخاب می‌شوند که با مطلب فعلی در همان دسته‌بندی (یا برچسب) باشند؛ برای محصول، دسته‌بندی و برچسب محصول.</p>
    </div>
@else
    @php
        // رنگ عادی/هاور با زبانه‌های .pb-state-tabs (stateTab.{key})
        $pnColors = function (string $state, string $base, string $label) use ($fx) {
            return '<div class="pb-state-tabs" style="margin-top:8px">'
                . '<button type="button" :class="{active: (stateTab.' . $state . '||\'normal\')===\'normal\'}" @click="stateTab.' . $state . '=\'normal\'">عادی</button>'
                . '<button type="button" :class="{active: stateTab.' . $state . '===\'hover\'}" @click="stateTab.' . $state . '=\'hover\'">هاور</button></div>'
                . '<template x-if="(stateTab.' . $state . '||\'normal\')===\'normal\'"><div>' . view($fx . '_color_field', ['path' => 'content.pnStyle.' . $base, 'label' => $label])->render() . '</div></template>'
                . '<template x-if="stateTab.' . $state . '===\'hover\'"><div>' . view($fx . '_color_field', ['path' => 'content.pnStyle.' . $base . 'Hover', 'label' => $label])->render() . '</div></template>';
        };
    @endphp
    <div>
        <template x-if="selected.content.showLabel">
            <div>
                @include($fx . '_product_acc', ['key' => 'pnStyleLabel', 'title' => 'برچسب'])
                <template x-if="activeSidebarSections.pnStyleLabel">
                    <div class="pb-accordion-body">
                        {!! $pnColors('pnLabel', 'labelColor', 'رنگ') !!}
                        @include($fx . '_typography_field', ['path' => 'content.pnStyle.labelTypography'])
                    </div>
                </template>
            </div>
        </template>
        <template x-if="selected.content.showTitle">
            <div>
                @include($fx . '_product_acc', ['key' => 'pnStyleTitle', 'title' => 'عنوان مطلب'])
                <template x-if="activeSidebarSections.pnStyleTitle">
                    <div class="pb-accordion-body">
                        {!! $pnColors('pnTitle', 'titleColor', 'رنگ') !!}
                        @include($fx . '_typography_field', ['path' => 'content.pnStyle.titleTypography'])
                    </div>
                </template>
            </div>
        </template>
        <template x-if="selected.content.showArrow">
            <div>
                @include($fx . '_product_acc', ['key' => 'pnStyleArrow', 'title' => 'پیکان'])
                <template x-if="activeSidebarSections.pnStyleArrow">
                    <div class="pb-accordion-body">
                        {!! $pnColors('pnArrow', 'arrowColor', 'رنگ') !!}
                        @include($fx . '_size_field', ['path' => 'content.pnStyle.arrowSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                        @include($fx . '_size_field', ['path' => 'content.pnStyle.arrowGap', 'label' => 'فاصله', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 60])
                    </div>
                </template>
            </div>
        </template>
        <template x-if="selected.content.showBorders">
            <div>
                @include($fx . '_product_acc', ['key' => 'pnStyleBorders', 'title' => 'کادرها'])
                <template x-if="activeSidebarSections.pnStyleBorders">
                    <div class="pb-accordion-body">
                        @include($fx . '_color_field', ['path' => 'content.pnStyle.borderColor', 'label' => 'رنگ'])
                        @include($fx . '_size_field', ['path' => 'content.pnStyle.borderWidth', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px'], 'max' => 10])
                        @include($fx . '_size_field', ['path' => 'content.pnStyle.borderSpacing', 'label' => 'فاصله', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 80])
                    </div>
                </template>
            </div>
        </template>
    </div>
@endif
</template>
