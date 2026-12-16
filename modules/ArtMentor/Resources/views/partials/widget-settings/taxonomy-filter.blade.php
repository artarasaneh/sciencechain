{{--
    ویجت «فیلتر طبقه‌بندی» (taxonomy-filter؛ Taxonomy Filter المنتور پرو) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹).
    $tab: content | style. برچسب‌ها از دو فیلم پنل فارسی المنتور کاربر: تب محتوا «طرح بندی» (شبکه حلقه انتخاب شده،
    طبقه بندی، جهت، ترازبندی مورد) و «تنظیمات» (منطق فیلتر: چند انتخابی، ترکیب منطقی؛ عناصر نمایش داده شده: موارد خالی،
    زیرطبقه‌ها + عمق، اولین مورد + عنوان اولین مورد، تعداد طبقه بندی ها، اسکرول افقی)؛ تب استایل «آیتم‌ها» و بعد چهار
    آکاردئون مشترک (RULES.md ۳.۵؛ مارک‌آپ دکمه است نه لینک ⇒ بدون «رنگ لینک‌ها»). پنل کاربر «منطق فلتر» (غلط تایپی) و
    «چیلد طبقه بندی» (ترجمه‌ی ماشینی Child Taxonomy) نشان می‌داد ⇒ این‌جا «منطق فیلتر» و «زیرطبقه‌ها»؛ «Select a widget»/
    «Select a taxonomy» انگلیسی ⇒ «یک شبکه حلقه انتخاب کنید»/«یک طبقه‌بندی انتخاب کنید».
    رندر: views/widgets/taxonomy-filter.blade.php — پیش‌فرض‌ها: js/widgets/taxonomy-filter.js — منطق: Support\TaxonomyFilter.
--}}
@php
    use Modules\ArtMentor\Support\TaxonomyFilter as TFS;
    $fx = 'artmentor::partials.widget-settings.';
    $w = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
    $hint = 'margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7';
    $sub = 'margin:12px 0 6px;font-size:12px;font-weight:600;color:#374151';
    $lb = TFS::labels();
    $ts = 'content.tfStyle.';
    $rf = fn (string $k) => "getResponsiveField(selected, '{$k}')";
    $rs = fn (string $k, string $expr) => "setResponsiveField(selected, '{$k}', {$expr})";
    // فهرست ریسپانسیو تک‌خطی
    $rSelect = function (string $path, string $label, array $opts, string $def) use ($fx, $rf, $rs, $w) {
        $h = '<div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px"><div style="display:flex;align-items:center;gap:4px">'
            . '<label class="pb-label" style="margin:0">' . e($label) . '</label>' . view($fx . '_bp_switch')->render() . '</div>'
            . '<select class="pb-input" style="width:' . $w . ';flex:none" @change="' . $rs($path, '$event.target.value') . '">';
        foreach ($opts as $v => $l) {
            $h .= '<option value="' . e($v) . '" :selected="(' . $rf($path) . " || '{$def}') === '" . e($v) . "'\">" . e($l) . '</option>';
        }

        return $h . '</select></div>';
    };
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'taxonomy-filter'">
@if ($tab === 'content')
    <div>
        {{-- ══ طرح بندی ══ --}}
        @include($fx . '_product_acc', ['key' => 'tfLayout', 'title' => 'طرح بندی'])
        <template x-if="activeSidebarSections.tfLayout">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="شبکه حلقه انتخاب شده">شبکه حلقه انتخاب شده</label>
                        <select class="pb-input" style="width:{{ $w }};flex:none" @change="tfSetGrid(selected, $event.target.value)">
                            <option value="" :selected="!selected.content.targetGrid">یک شبکه حلقه انتخاب کنید</option>
                            <template x-for="g in tfGrids()" :key="g.id">
                                <option :value="g.id" :selected="g.id === selected.content.targetGrid" x-text="g.label"></option>
                            </template>
                        </select>
                    </div>
                    <template x-if="!tfGrids().length">
                        <p style="{{ $hint }}">این برگه هنوز «شبکه حلقه» ندارد؛ اول یک شبکه حلقه بسازید، بعد این فیلتر را به آن وصل کنید.</p>
                    </template>
                </div>
                <template x-if="selected.content.targetGrid">
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">طبقه بندی</label>
                            <select class="pb-input" style="width:{{ $w }};flex:none" @change="selected.content.taxonomy = $event.target.value; isDirty = true">
                                <option value="" :selected="!selected.content.taxonomy">یک طبقه‌بندی انتخاب کنید</option>
                                <template x-for="t in tfTaxonomies(selected)" :key="t.value">
                                    <option :value="t.value" :selected="t.value === selected.content.taxonomy" x-text="t.label"></option>
                                </template>
                            </select>
                        </div>
                        <template x-if="!tfTaxonomies(selected).length">
                            <p style="{{ $hint }}">منبع این شبکه حلقه (برگه‌ها یا فهرست دسته‌ها) طبقه‌بندی ندارد؛ منبع «پرس‌وجو»ی شبکه را نوشته، محصول یا پروژه کنید.</p>
                        </template>
                    </div>
                </template>
                <div class="pb-field">{!! $rSelect('content.direction', 'جهت', $lb['direction'], 'horizontal') !!}</div>
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <div style="display:flex;align-items:center;gap:4px">
                            <label class="pb-label" style="margin:0">ترازبندی مورد</label>
                            @include($fx . '_bp_switch')
                        </div>
                        <div class="pb-btn-group pb-btn-group-icons">
                            @foreach ([['start', 'ابتدا', 'mdi mdi-format-align-right'], ['center', 'وسط', 'mdi mdi-format-align-center'], ['end', 'انتها', 'mdi mdi-format-align-left'], ['stretch', 'کشیده', 'mdi mdi-format-align-justify']] as [$v, $t, $ic])
                                <button type="button" :class="{active: ({{ $rf('content.itemAlign') }} || 'center') === '{{ $v }}'}" @click="{{ $rs('content.itemAlign', "'" . $v . "'") }}" title="{{ $t }}"><i class="{{ $ic }}" aria-hidden="true"></i></button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ══ تنظیمات ══ --}}
        @include($fx . '_product_acc', ['key' => 'tfSettings', 'title' => 'تنظیمات'])
        <template x-if="activeSidebarSections.tfSettings">
            <div class="pb-accordion-body">
                <p style="{{ $sub }}">منطق فیلتر</p>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.multiple', 'label' => 'چند انتخابی'])
                <template x-if="selected.content.multiple">
                    <div>
                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.logic', 'label' => 'ترکیب منطقی', 'width' => $w, 'options' => $lb['logic']])
                        <p style="{{ $hint }}">«و»: فقط مواردی که همه‌ی طبقه‌های انتخاب‌شده را دارند. «یا»: مواردی که دست‌کم یکی را دارند.</p>
                    </div>
                </template>
                <p style="{{ $sub }}">عناصر نمایش داده شده</p>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showEmpty', 'label' => 'موارد خالی'])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showChildren', 'label' => 'زیرطبقه‌ها'])
                <template x-if="selected.content.showChildren">
                    <div>@include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.depth', 'label' => 'عمق', 'width' => '80px', 'options' => $lb['depth']])</div>
                </template>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showFirst', 'label' => 'اولین مورد'])
                <template x-if="selected.content.showFirst">
                    <div>@include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.firstTitle', 'label' => 'عنوان اولین مورد', 'width' => $w, 'placeholder' => 'همه'])</div>
                </template>
                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.limit', 'label' => 'تعداد طبقه بندی ها', 'min' => 1, 'max' => 200, 'step' => 1, 'width' => '80px', 'placeholder' => 'همه'])
                <template x-if="({{ $rf('content.direction') }} || 'horizontal') === 'horizontal'">
                    <div class="pb-field">
                        {!! $rSelect('content.hScroll', 'اسکرول افقی', $lb['scroll'], 'off') !!}
                        <p style="{{ $hint }}">اگر موارد در کانتینر اصلی خود جا نمی‌شوند، پیمایش کنید.</p>
                    </div>
                </template>
            </div>
        </template>
    </div>
@else
    <div>
        {{-- ══ آیتم‌ها ══ --}}
        @include($fx . '_product_acc', ['key' => 'tfStyleItems', 'title' => 'آیتم‌ها'])
        <template x-if="activeSidebarSections.tfStyleItems">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => $ts . 'itemGap', 'label' => 'فاصله بین موارد', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_typography_field', ['path' => $ts . 'itemTypo'])
                <div class="pb-state-tabs" style="margin-top:8px">
                    <button type="button" :class="{active: (stateTab.tfItem || 'normal') === 'normal'}" @click="stateTab.tfItem = 'normal'">نرمال</button>
                    <button type="button" :class="{active: stateTab.tfItem === 'hover'}" @click="stateTab.tfItem = 'hover'">هاور</button>
                    <button type="button" :class="{active: stateTab.tfItem === 'active'}" @click="stateTab.tfItem = 'active'">فعال</button>
                </div>
                @foreach (['normal' => '', 'hover' => 'Hover', 'active' => 'Active'] as $state => $sfx)
                    <template x-if="(stateTab.tfItem || 'normal') === '{{ $state }}'">
                        <div>
                            @include($fx . '_color_field', ['path' => $ts . 'itemColor' . $sfx, 'label' => 'رنگ متن'])
                            @include($fx . '_mm_shadow', ['p' => $ts . 'itemTShadow' . $sfx, 'text' => true, 'shadowLabel' => 'سایه متن'])
                            @include($fx . '_mm_bg', ['p' => $ts . 'itemBg' . $sfx])
                            @include($fx . '_mm_border', ['p' => $ts . 'itemBorder' . $sfx])
                            @include($fx . '_mm_shadow', ['p' => $ts . 'itemShadow' . $sfx])
                        </div>
                    </template>
                @endforeach
                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    @include($fx . '_spacing_field', ['path' => $ts . 'itemRadius', 'label' => 'حاشیه گرد'])
                    @include($fx . '_spacing_field', ['path' => $ts . 'itemPadding', 'label' => 'فاصله داخلی'])
                </div>
            </div>
        </template>
    </div>
@endif
</template>
