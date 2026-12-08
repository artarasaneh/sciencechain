{{--
    ویجت «نمونه کار» (portfolio) — پنل تنظیمات، فقط تب «استایل» (قانون ۴.۷).
    مرجع: عکس 05 و 06 کاربر (۲۰۲۶-۱۲-۰۸):
      آیتم‌ها:   مرز میان ستون‌ها · ردیف Gap · حاشیه گرد (بالا/راست/پایین/چپ + قفل)
      پوشش مورد: رنگ پس زمینه · (خط جداکننده) · رنگ · تایپوگرافی
      نوار فیلتر (عکس 08): رنگ · رنگ فعال · تایپوگرافی · فاصله بینابینی (10px) · فاصله (10px)
                  — فقط وقتی «نمایش» نوار فیلتر در تب محتوا روشن است (شرط بخش در المنتور).
    در عکس‌ها، هیچ‌کدام از فیلدهای اندازه‌ای آیکون دستگاه ندارند ⇒ ریسپانسیو نیستند.
    آیکون کره‌زمین (رنگ/تایپوگرافی سراسری المنتور) طبق قانون پروژه ساخته نمی‌شود (معادلی ندارد).
    رندر: views/widgets/portfolio.blade.php (همه‌ی کلیدها زیر content.portfolioStyle).
--}}
@php
    $pfSliders = [
        ['key' => 'columnGap', 'label' => 'مرز میان ستون‌ها'],
        ['key' => 'rowGap', 'label' => 'ردیف Gap'],
    ];
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'portfolio'">
    <div>
        {{-- ── آیتم‌ها ── --}}
        <div class="pb-accordion-header" @click="toggleSection('pfStyleItems')">
            <span>آیتم‌ها</span>
            <span x-text="activeSidebarSections.pfStyleItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.pfStyleItems">
            <div class="pb-accordion-body">
                @foreach ($pfSliders as $i => $f)
                    @php($p = 'selected.content.portfolioStyle.' . $f['key'])
                    <div class="pb-field" @if($i) style="margin-top:10px" @endif>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                            <label class="pb-label" style="margin:0">{{ $f['label'] }}</label>
                            <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                                    :value="{{ $p }}.unit" @change="{{ $p }}.unit = $event.target.value">
                                <option>px</option><option>em</option><option>rem</option><option>vw</option>
                            </select>
                        </div>
                        <div style="display:flex;align-items:center;gap:6px">
                            <input type="range" class="pb-slider" min="0" style="flex:1"
                                   :max="{{ $p }}.unit === 'px' ? 100 : 10" :step="{{ $p }}.unit === 'px' ? 1 : 0.1"
                                   :value="{{ $p }}.value || 0"
                                   @input="{{ $p }}.value = +$event.target.value">
                            <input type="number" class="pb-input" min="0" step="0.1"
                                   :value="{{ $p }}.value"
                                   @input="{{ $p }}.value = $event.target.value === '' ? '' : +$event.target.value"
                                   style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                        </div>
                    </div>
                @endforeach

                {{-- حاشیه گرد — DIMENSIONS المنتور (۴ گوشه به ترتیب بالا/راست/پایین/چپ + قفل) --}}
                @php($r = 'selected.content.portfolioStyle.borderRadius')
                <div class="pb-field" style="margin-top:10px">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">حاشیه گرد</label>
                        <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                                :value="{{ $r }}.unit" @change="{{ $r }}.unit = $event.target.value">
                            <option>px</option><option>%</option><option>em</option><option>rem</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <div class="pb-4-grid" style="flex:1">
                            @foreach ([['بالا','top'],['راست','right'],['پایین','bottom'],['چپ','left']] as [$sideLabel, $sideKey])
                                <input type="number" class="pb-input" min="0" title="{{ $sideLabel }}"
                                       :value="{{ $r }}.{{ $sideKey }}"
                                       @input="const v = $event.target.value === '' ? '' : +$event.target.value; if ({{ $r }}.linked) { {{ $r }}.top = v; {{ $r }}.right = v; {{ $r }}.bottom = v; {{ $r }}.left = v; } else { {{ $r }}.{{ $sideKey }} = v; }">
                            @endforeach
                        </div>
                        <button type="button" class="pb-link-btn" :class="{active: {{ $r }}.linked}"
                                @click="{{ $r }}.linked = !{{ $r }}.linked" :title="linkTooltip({{ $r }}.linked)">
                            <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="pb-4-grid-labels">
                        <span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span>
                    </div>
                </div>
            </div>
        </template>

        {{-- ── پوشش مورد (روکش هر آیتم) ── --}}
        <div class="pb-accordion-header" @click="toggleSection('pfStyleOverlay')">
            <span>پوشش مورد</span>
            <span x-text="activeSidebarSections.pfStyleOverlay ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.pfStyleOverlay">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.portfolioStyle.overlayBg', 'label' => 'رنگ پس زمینه'])
                <template x-if="selected.content.showTitle">
                    <div style="border-top:1px solid #f1f5f9;margin-top:10px;padding-top:10px">
                        @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.portfolioStyle.titleColor', 'label' => 'رنگ'])
                        @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.portfolioStyle.titleTypography'])
                    </div>
                </template>
            </div>
        </template>

        {{-- ── نوار فیلتر (عکس 08) — فقط وقتی «نمایش» نوار فیلتر روشن است ── --}}
        <template x-if="selected.content.showFilterBar">
            <div>
                <div class="pb-accordion-header" @click="toggleSection('pfStyleFilter')">
                    <span>نوار فیلتر</span>
                    <span x-text="activeSidebarSections.pfStyleFilter ? '▲' : '▼'"></span>
                </div>
                <template x-if="activeSidebarSections.pfStyleFilter">
                    <div class="pb-accordion-body">
                        @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.portfolioStyle.filterColor', 'label' => 'رنگ'])
                        @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.portfolioStyle.filterActiveColor', 'label' => 'رنگ فعال'])
                        @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.portfolioStyle.filterTypography'])
                        @foreach ([['key' => 'filterItemSpacing', 'label' => 'فاصله بینابینی'], ['key' => 'filterSpacing', 'label' => 'فاصله']] as $f)
                            @php($p = 'selected.content.portfolioStyle.' . $f['key'])
                            <div class="pb-field" style="margin-top:10px">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                    <label class="pb-label" style="margin:0">{{ $f['label'] }}</label>
                                    <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                                            :value="{{ $p }}.unit" @change="{{ $p }}.unit = $event.target.value">
                                        <option>px</option><option>em</option><option>rem</option>
                                    </select>
                                </div>
                                <div style="display:flex;align-items:center;gap:6px">
                                    <input type="range" class="pb-slider" min="0" style="flex:1"
                                           :max="{{ $p }}.unit === 'px' ? 50 : 5" :step="{{ $p }}.unit === 'px' ? 1 : 0.1"
                                           :value="{{ $p }}.value || 0"
                                           @input="{{ $p }}.value = +$event.target.value">
                                    <input type="number" class="pb-input" min="0" step="0.1"
                                           :value="{{ $p }}.value"
                                           @input="{{ $p }}.value = $event.target.value === '' ? '' : +$event.target.value"
                                           style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>
