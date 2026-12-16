{{--
    ویجت «منو» (mega-menu؛ «Menu»ی تودرتوی المنتور) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹). $tab: content | style.
    برچسب‌ها از پنل فارسی المنتور کاربر: تب محتوا از عکس‌های menu-01 و menu-c02…c13 («طرح بندی»، «افکت کشویی»، «تنظیم منو»،
    «تنظیمات اضافی»)، تب استایل از فیلم کاربر (۳۲ فریم: «موارد منو»، «آیکون»، «نشانگر کشویی»، «تنظیم منو»، «محتوا»، «منو
    کشویی») و بعد چهار آکاردئون مشترک + «رنگ لینک‌ها» (RULES.md ۳.۵). برچسب‌هایی که پنل کاربر انگلیسی یا ترجمه‌ی ماشینی نشان
    می‌داد این‌جا فارسی‌اند: «نام منو» (Menu Name)، «باز شدن با» («روشن را باز کنید» = Open On)، نام انیمیشن‌های هاور.
    رندر: views/widgets/mega-menu.blade.php — پیش‌فرض‌ها: js/widgets/mega-menu.js — منطق: Support\MegaMenuWidget.
--}}
@php
    use Modules\ArtMentor\Support\MegaMenuWidget as MMW;
    $fx = 'artmentor::partials.widget-settings.';
    $w = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
    $hint = 'margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7';
    $sub = 'margin:12px 0 6px;font-size:12px;font-weight:600;color:#374151';
    $lb = MMW::labels();
    $hov = MMW::hoverAnimations();
    $ms = 'content.mmStyle.';
    $rf = fn (string $k) => "getResponsiveField(selected, '{$k}')";
    $rs = fn (string $k, string $expr) => "setResponsiveField(selected, '{$k}', {$expr})";
    // ردیف دکمه‌های آیکونی ریسپانسیو (همیشه یکی فعال)
    $iconGroup = function (string $path, string $label, array $btns, string $def) use ($fx, $rf, $rs) {
        $h = '<div class="pb-field"><div style="display:flex;align-items:center;justify-content:space-between"><div style="display:flex;align-items:center;gap:4px">'
            . '<label class="pb-label" style="margin:0">' . e($label) . '</label>' . view($fx . '_bp_switch')->render() . '</div><div class="pb-btn-group pb-btn-group-icons">';
        foreach ($btns as [$v, $t, $ic]) {
            $h .= '<button type="button" :class="{active: (' . $rf($path) . " || '{$def}') === '{$v}'}\" @click=\"" . $rs($path, "'{$v}'") . '" title="' . e($t) . '"><i class="' . e($ic) . '" aria-hidden="true"></i></button>';
        }

        return $h . '</div></div></div>';
    };
    // ردیف انتخاب آیکون (کتابخانه‌ی آیکون ویرایشگر)؛ ✕ ⇒ بدون آیکون
    $iconPick = function (string $path, string $label) {
        return '<div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">'
            . '<label class="pb-label" style="margin:0">' . e($label) . '</label><span style="display:flex;align-items:center;gap:4px">'
            . '<button type="button" class="pb-nested-icon-btn" title="انتخاب آیکون" @click="openIconPicker(cls => { selected.' . $path . ' = cls; isDirty = true })">'
            . '<i :class="selected.' . $path . " || 'ti ti-photo-plus'\" aria-hidden=\"true\"></i></button>"
            . '<template x-if="selected.' . $path . '"><button type="button" class="pb-nested-item__btn" title="بدون آیکون" @click="selected.' . $path . " = ''; isDirty = true\"><i class=\"ti ti-x\" aria-hidden=\"true\"></i></button></template>"
            . '</span></div></div>';
    };
    $stateTabs = function (string $key, bool $withActive = true, bool $withHover = true) {
        $h = '<div class="pb-state-tabs" style="margin-top:8px">'
            . '<button type="button" :class="{active: (stateTab.' . $key . "||'normal')==='normal'}\" @click=\"stateTab.{$key}='normal'\">نرمال</button>";
        if ($withHover) $h .= '<button type="button" :class="{active: stateTab.' . $key . "==='hover'}\" @click=\"stateTab.{$key}='hover'\">هاور</button>";
        if ($withActive) $h .= '<button type="button" :class="{active: stateTab.' . $key . "==='active'}\" @click=\"stateTab.{$key}='active'\">فعال</button>";

        return $h . '</div>';
    };
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'mega-menu'">
@if ($tab === 'content')
    <div>
        {{-- ══ طرح بندی ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmLayout', 'title' => 'طرح بندی'])
        <template x-if="activeSidebarSections.mmLayout">
            <div class="pb-accordion-body">
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.menuName', 'label' => 'نام منو', 'width' => $w, 'placeholder' => 'منو'])
                <p style="{{ $sub }}">موارد منو</p>
                @include($fx . 'nested-items', ['noun' => 'مورد', 'withIcon' => true, 'mega' => true])
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.contentWidth', 'label' => 'عرض محتوا', 'width' => $w, 'options' => $lb['contentWidth']])
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.itemLayout', 'label' => 'طرح بندی مورد', 'width' => $w, 'options' => $lb['itemLayout']])
                {!! $iconGroup('content.itemPosition', 'موقعیت مورد', [['start', 'ابتدا', 'mdi mdi-format-align-right'], ['center', 'وسط', 'mdi mdi-format-align-center'], ['end', 'انتها', 'mdi mdi-format-align-left'], ['stretch', 'کشیده', 'mdi mdi-format-align-justify']], 'start') !!}
                <p style="{{ $sub }}">نشانگر کشویی</p>
                {!! $iconPick('content.indicatorIcon', 'آیکون') !!}
                {!! $iconPick('content.indicatorIconActive', 'آیکون فعال') !!}
            </div>
        </template>

        {{-- ══ افکت کشویی ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmEffect', 'title' => 'افکت کشویی'])
        <template x-if="activeSidebarSections.mmEffect">
            <div class="pb-accordion-body">
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.openOn', 'label' => 'باز شدن با', 'width' => $w, 'options' => $lb['openOn']])
                <template x-if="(selected.content.openOn || 'hover') === 'hover'">
                    <p style="{{ $hint }}">در ویرایشگر هم هاور مثل سایت کار می‌کند؛ موردی که داخلش ویرایش می‌کنید (یا از فهرست بالا باز کرده‌اید) باز می‌ماند.</p>
                </template>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.animation', 'label' => 'انیمیشن', 'width' => $w, 'options' => $lb['animation']])
            </div>
        </template>

        {{-- ══ تنظیم منو (دکمه‌ی منو در حالت کرکره‌ای) ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmToggle', 'title' => 'تنظیم منو'])
        <template x-if="activeSidebarSections.mmToggle">
            <div class="pb-accordion-body">
                {!! $iconGroup('content.toggleAlign', 'ترازبندی', [['start', 'ابتدا', 'mdi mdi-format-align-right'], ['center', 'وسط', 'mdi mdi-format-align-center'], ['end', 'انتها', 'mdi mdi-format-align-left']], 'center') !!}
                {!! $stateTabs('mmTgContent') !!}
                <template x-if="(stateTab.mmTgContent || 'normal') === 'normal'">
                    <div>{!! $iconPick('content.toggleIcon', 'آیکون') !!}</div>
                </template>
                <template x-if="stateTab.mmTgContent === 'hover'">
                    <div>@include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.toggleHoverAnimation', 'label' => 'انیمیشن به هنگام قرارگیری موس', 'width' => $w, 'options' => $hov])</div>
                </template>
                <template x-if="stateTab.mmTgContent === 'active'">
                    <div>{!! $iconPick('content.toggleIconActive', 'آیکون') !!}</div>
                </template>
            </div>
        </template>

        {{-- ══ تنظیمات اضافی ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmExtra', 'title' => 'تنظیمات اضافی'])
        <template x-if="activeSidebarSections.mmExtra">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <div style="display:flex;align-items:center;gap:4px">
                            <label class="pb-label" style="margin:0">اسکرول افقی</label>
                            @include($fx . '_bp_switch')
                        </div>
                        <select class="pb-input" style="width:{{ $w }};flex:none" @change="{{ $rs('content.scroll', '$event.target.value') }}">
                            @foreach ($lb['scroll'] as $v => $l)
                                <option value="{{ $v }}" :selected="({{ $rf('content.scroll') }} || 'off') === '{{ $v }}'">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p style="{{ $hint }}">توجه: اگر موارد منو در محفظه اصلی خود قرار نمی‌گیرند، پیمایش کنید.</p>
                </div>
                <div class="pb-field">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.breakpoint', 'label' => 'نقطه انفصال', 'width' => $w, 'options' => $lb['breakpoint']])
                    <p style="{{ $hint }}">توجه: طرح‌بندی مورد در هر صفحه‌ای که کوچک‌تر از نقطه شکست انتخاب‌شده باشد، به کشویی تغییر می‌کند.</p>
                </div>
            </div>
        </template>
    </div>
@else
    <div>
        {{-- ══ موارد منو ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmStyleItems', 'title' => 'موارد منو'])
        <template x-if="activeSidebarSections.mmStyleItems">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => $ms . 'itemGap', 'label' => 'فاصله بین موارد', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_size_field', ['path' => $ms . 'contentDistance', 'label' => 'فاصله از محتوا', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_typography_field', ['path' => $ms . 'itemTypo'])
                {!! $stateTabs('mmItem') !!}
                @foreach (['normal' => '', 'hover' => 'Hover', 'active' => 'Active'] as $state => $sfx)
                    <template x-if="(stateTab.mmItem || 'normal') === '{{ $state }}'">
                        <div>
                            @include($fx . '_color_field', ['path' => $ms . 'itemColor' . $sfx, 'label' => 'رنگ'])
                            @include($fx . '_mm_shadow', ['p' => $ms . 'itemTShadow' . $sfx, 'text' => true])
                            @include($fx . '_mm_bg', ['p' => $ms . 'itemBg' . $sfx])
                            @include($fx . '_mm_border', ['p' => $ms . 'itemBorder' . $sfx])
                            @include($fx . '_mm_shadow', ['p' => $ms . 'itemShadow' . $sfx])
                            @if ($state === 'hover')
                                @include($fx . '_fx_row', ['type' => 'select', 'path' => $ms . 'itemHoverAnimation', 'label' => 'انیمیشن به هنگام قرارگیری موس', 'width' => $w, 'options' => $hov])
                                @include($fx . '_fx_row', ['type' => 'number', 'path' => $ms . 'itemTransition', 'label' => 'مدت انتقال (ms)', 'min' => 0, 'max' => 3000, 'step' => 50, 'width' => '80px', 'placeholder' => '300'])
                            @endif
                            @if ($state === 'normal')
                                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                                    @include($fx . '_fx_row', ['type' => 'toggle', 'path' => $ms . 'divider', 'label' => 'تقسیم کننده'])
                                </div>
                                <template x-if="selected.content.mmStyle.divider">
                                    <div>
                                        @include($fx . '_fx_row', ['type' => 'select', 'path' => $ms . 'dividerStyle', 'label' => 'استایل', 'width' => $w, 'options' => $lb['divider']])
                                        @include($fx . '_size_field', ['path' => $ms . 'dividerWidth', 'label' => 'عرض', 'units' => ['px'], 'max' => 10])
                                        @include($fx . '_size_field', ['path' => $ms . 'dividerHeight', 'label' => 'ارتفاع', 'responsive' => true, 'units' => ['%', 'px']])
                                        @include($fx . '_color_field', ['path' => $ms . 'dividerColor', 'label' => 'رنگ'])
                                    </div>
                                </template>
                            @endif
                        </div>
                    </template>
                @endforeach
                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    @include($fx . '_spacing_field', ['path' => $ms . 'itemRadius', 'label' => 'حاشیه گرد'])
                    @include($fx . '_spacing_field', ['path' => $ms . 'itemPadding', 'label' => 'فاصله داخلی'])
                </div>
            </div>
        </template>

        {{-- ══ آیکون (آیکون هر مورد) ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmStyleIcon', 'title' => 'آیکون'])
        <template x-if="activeSidebarSections.mmStyleIcon">
            <div class="pb-accordion-body">
                {!! $iconGroup($ms . 'iconPosition', 'موقعیت', [['start', 'ابتدا', 'mdi mdi-format-horizontal-align-right'], ['top', 'بالا', 'mdi mdi-format-vertical-align-top'], ['end', 'انتها', 'mdi mdi-format-horizontal-align-left'], ['bottom', 'پایین', 'mdi mdi-format-vertical-align-bottom']], 'start') !!}
                @include($fx . '_size_field', ['path' => $ms . 'iconSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_size_field', ['path' => $ms . 'iconGap', 'label' => 'فاصله', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {!! $stateTabs('mmIcon') !!}
                @foreach (['normal' => '', 'hover' => 'Hover', 'active' => 'Active'] as $state => $sfx)
                    <template x-if="(stateTab.mmIcon || 'normal') === '{{ $state }}'">
                        <div>@include($fx . '_color_field', ['path' => $ms . 'iconColor' . $sfx, 'label' => 'رنگ'])</div>
                    </template>
                @endforeach
            </div>
        </template>

        {{-- ══ نشانگر کشویی ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmStyleInd', 'title' => 'نشانگر کشویی'])
        <template x-if="activeSidebarSections.mmStyleInd">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => $ms . 'indSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_size_field', ['path' => $ms . 'indRotate', 'label' => 'چرخش', 'responsive' => true, 'units' => ['deg'], 'max' => 360])
                @include($fx . '_size_field', ['path' => $ms . 'indGap', 'label' => 'فضا', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {!! $stateTabs('mmInd') !!}
                @foreach (['normal' => '', 'hover' => 'Hover', 'active' => 'Active'] as $state => $sfx)
                    <template x-if="(stateTab.mmInd || 'normal') === '{{ $state }}'">
                        <div>@include($fx . '_color_field', ['path' => $ms . 'indColor' . $sfx, 'label' => 'رنگ'])</div>
                    </template>
                @endforeach
            </div>
        </template>

        {{-- ══ تنظیم منو (دکمه‌ی منو) ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmStyleToggle', 'title' => 'تنظیم منو'])
        <template x-if="activeSidebarSections.mmStyleToggle">
            <div class="pb-accordion-body">
                <p style="{{ $sub }};margin-top:0">آیکون تغییر وضعیت</p>
                @include($fx . '_size_field', ['path' => $ms . 'toggleSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {!! $stateTabs('mmTg') !!}
                @foreach (['normal' => '', 'hover' => 'Hover', 'active' => 'Active'] as $state => $sfx)
                    <template x-if="(stateTab.mmTg || 'normal') === '{{ $state }}'">
                        <div>
                            @include($fx . '_color_field', ['path' => $ms . 'toggleColor' . $sfx, 'label' => 'رنگ'])
                            @include($fx . '_mm_bg', ['p' => $ms . 'toggleBg' . $sfx])
                            @include($fx . '_mm_border', ['p' => $ms . 'toggleBorder' . $sfx])
                            @include($fx . '_mm_shadow', ['p' => $ms . 'toggleShadow' . $sfx])
                        </div>
                    </template>
                @endforeach
                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    @include($fx . '_spacing_field', ['path' => $ms . 'toggleRadius', 'label' => 'حاشیه گرد'])
                    @include($fx . '_spacing_field', ['path' => $ms . 'togglePadding', 'label' => 'فاصله داخلی'])
                    @include($fx . '_size_field', ['path' => $ms . 'toggleDistance', 'label' => 'فاصله از کشویی', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                </div>
            </div>
        </template>

        {{-- ══ محتوا (کادر محتوای کشویی) ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmStyleContent', 'title' => 'محتوا'])
        <template x-if="activeSidebarSections.mmStyleContent">
            <div class="pb-accordion-body">
                @include($fx . '_mm_bg', ['p' => $ms . 'contentBg'])
                @include($fx . '_mm_border', ['p' => $ms . 'contentBorder'])
                @include($fx . '_spacing_field', ['path' => $ms . 'contentRadius', 'label' => 'حاشیه گرد'])
                @include($fx . '_mm_shadow', ['p' => $ms . 'contentShadow'])
                @include($fx . '_spacing_field', ['path' => $ms . 'contentPadding', 'label' => 'فاصله داخلی'])
            </div>
        </template>

        {{-- ══ منو کشویی (فقط طرح کرکره‌ای) ══ --}}
        @include($fx . '_product_acc', ['key' => 'mmStyleDd', 'title' => 'منو کشویی'])
        <template x-if="activeSidebarSections.mmStyleDd">
            <div class="pb-accordion-body">
                <p style="{{ $sub }};margin-top:0">موارد منو</p>
                <p style="{{ $hint }};margin:0 0 6px">هنگامی که منو به طرح‌بندی کشویی تغییر می‌کند، سبک‌ها برای موارد اعمال می‌شوند</p>
                {!! $stateTabs('mmDd', true, false) !!}
                @foreach (['normal' => '', 'active' => 'Active'] as $state => $sfx)
                    <template x-if="(stateTab.mmDd || 'normal') === '{{ $state }}'">
                        <div>
                            @include($fx . '_color_field', ['path' => $ms . 'ddItemColor' . $sfx, 'label' => 'رنگ متن'])
                            @include($fx . '_mm_bg', ['p' => $ms . 'ddItemBg' . $sfx])
                            @include($fx . '_mm_shadow', ['p' => $ms . 'ddItemShadow' . $sfx])
                        </div>
                    </template>
                @endforeach
                <p style="{{ $sub }}">جعبه کشویی</p>
                <p style="{{ $hint }};margin:0 0 6px">به کادر کشویی که حاوی موارد منو است استایل بدهید.</p>
                @include($fx . '_mm_border', ['p' => $ms . 'ddBoxBorder'])
                @include($fx . '_spacing_field', ['path' => $ms . 'ddBoxRadius', 'label' => 'حاشیه گرد'])
                @include($fx . '_mm_shadow', ['p' => $ms . 'ddBoxShadow'])
            </div>
        </template>
    </div>
@endif
</template>
