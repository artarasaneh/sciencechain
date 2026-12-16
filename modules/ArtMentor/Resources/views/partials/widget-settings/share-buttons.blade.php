{{--
    ویجت «دکمه‌های اشتراک‌گذاری» (share-buttons) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹). $tab: content | style.
    فهرست شبکه‌ها فقط از PHP (Support\ShareButtons::panelNetworks) با @js — نسخه‌ی دوم در JS نیست.
    رندر: views/widgets/share-buttons.blade.php (کلیدهای استایل زیر content.sbStyle). پیش‌فرض‌ها: js/widgets/share-buttons.js
--}}
@php
    $fx = 'artmentor::partials.widget-settings.';
    $sbNets = \Modules\ArtMentor\Support\ShareButtons::panelNetworks();
    $sbW = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'share-buttons'">
@if ($tab === 'content')
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9" x-data="{ sbNets: {{ \Illuminate\Support\Js::from($sbNets) }}, openItem: null }">
        {{-- فهرست دکمه‌ها: کلیک روی ردیف ⇒ شبکه و برچسب سفارشی؛ بالا/پایین، تکثیر، حذف --}}
        <div class="pb-field pb-nested-items">
            <template x-for="(it, i) in (selected.content.items || [])" :key="it._id || ('sb' + i)">
                <div class="pb-nested-item" :class="{ 'is-open': openItem === it._id }">
                    <div class="pb-nested-item__row" role="button" tabindex="0"
                         :aria-expanded="openItem === it._id ? 'true' : 'false'"
                         @click="openItem = openItem === it._id ? null : it._id"
                         @keydown.enter.prevent="openItem = openItem === it._id ? null : it._id">
                        <i class="pb-nested-item__icon" :class="(sbNets[it.network] || ['', 'fa-solid fa-share-nodes'])[1]" aria-hidden="true"></i>
                        <span class="pb-nested-item__title" x-text="(it.label || '').trim() || (sbNets[it.network] || [it.network])[0]" :title="(it.label || '').trim() || (sbNets[it.network] || [it.network])[0]"></span>
                        <span class="pb-nested-item__actions" @click.stop>
                            <button type="button" class="pb-nested-item__btn" title="بالا" :disabled="i === 0" @click="moveShareItem(selected, i, -1)"><i class="ti ti-chevron-up" aria-hidden="true"></i></button>
                            <button type="button" class="pb-nested-item__btn" title="پایین" :disabled="i === selected.content.items.length - 1" @click="moveShareItem(selected, i, 1)"><i class="ti ti-chevron-down" aria-hidden="true"></i></button>
                            <button type="button" class="pb-nested-item__btn" title="تکثیر" @click="duplicateShareItem(selected, i)"><i class="ti ti-copy" aria-hidden="true"></i></button>
                            <button type="button" class="pb-nested-item__btn pb-nested-item__btn--danger" title="حذف" @click="removeShareItem(selected, i)"><i class="ti ti-trash" aria-hidden="true"></i></button>
                        </span>
                    </div>
                    <template x-if="openItem === it._id">
                        <div class="pb-nested-item__body">
                            <div class="pb-field">
                                <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                    <label class="pb-label" style="margin:0">شبکه</label>
                                    <select class="pb-input" style="width:{{ $sbW }}" x-model="it.network">
                                        @foreach ($sbNets as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="pb-field">
                                <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                    <label class="pb-label" style="margin:0">برچسب سفارشی</label>
                                    <input type="text" class="pb-input" style="width:{{ $sbW }}" dir="auto" x-model="it.label" :placeholder="(sbNets[it.network] || [''])[0]">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
            <button type="button" class="pb-nested-add" @click="addShareItem(selected, Object.keys(sbNets))">
                <i class="ti ti-plus" aria-hidden="true"></i><span>افزودن دکمه</span>
            </button>
        </div>

        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.view', 'label' => 'نمایش', 'width' => $sbW, 'options' => ['icon-text' => 'آیکون و متن', 'icon' => 'آیکون', 'text' => 'متن']])
        <template x-if="selected.content.view === 'icon-text'">
            @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.showLabel', 'label' => 'برچسب'])
        </template>
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.skin', 'label' => 'پوسته', 'width' => $sbW, 'options' => ['gradient' => 'گرادیان', 'minimal' => 'مینیمال', 'framed' => 'قاب‌دار', 'boxed' => 'آیکون جعبه‌ای', 'flat' => 'تخت']])
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.shape', 'label' => 'شکل', 'width' => $sbW, 'options' => ['square' => 'مربع', 'rounded' => 'گوشه‌گرد', 'circle' => 'دایره']])
        {{-- ستون‌ها (ریسپانسیو): خودکار = کنار هم با عرض محتوا؛ عدد = شبکه‌ی هم‌عرض --}}
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                <div style="display:flex;align-items:center;gap:4px">
                    <label class="pb-label" style="margin:0">ستون‌ها</label>
                    @include($fx . '_bp_switch')
                </div>
                <select class="pb-input" style="width:{{ $sbW }}" :value="String(getResponsiveField(selected, 'content.columns') ?? '0')" @change="setResponsiveField(selected, 'content.columns', $event.target.value)">
                    <option value="0">خودکار</option>
                    @foreach (['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶'] as $cv => $cl)<option value="{{ $cv }}">{{ $cl }}</option>@endforeach
                </select>
            </div>
        </div>
        <template x-if="['0', '', 'undefined', 'null'].includes(String(getResponsiveField(selected, 'content.columns')))">
            @include($fx . '_align_field', ['path' => 'content.align', 'label' => 'تراز', 'justifyTitle' => 'کشیده (پر کردن ردیف)'])
        </template>
        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.shareUrlType', 'label' => 'لینک هدف', 'width' => $sbW, 'options' => ['current' => 'صفحه‌ی فعلی', 'custom' => 'لینک سفارشی']])
        <template x-if="selected.content.shareUrlType === 'custom'">
            @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.shareUrl', 'label' => 'لینک', 'placeholder' => 'https://', 'width' => $sbW])
        </template>
    </div>
@else
    <div>
        @include($fx . '_product_acc', ['key' => 'sbStyleButtons', 'title' => 'دکمه‌ها'])
        <template x-if="activeSidebarSections.sbStyleButtons">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => 'content.sbStyle.columnGap', 'label' => 'فاصله‌ی ستون‌ها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_size_field', ['path' => 'content.sbStyle.rowGap', 'label' => 'فاصله‌ی ردیف‌ها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {{-- اندازه‌ی دکمه: ضریب بدون واحد (۱ = ۱۴px)؛ همه‌ی اندازه‌های em دکمه با آن بزرگ/کوچک می‌شوند --}}
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <div style="display:flex;align-items:center;gap:4px">
                            <label class="pb-label" style="margin:0">اندازه‌ی دکمه</label>
                            @include($fx . '_bp_switch')
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="0.5" max="2" step="0.05" style="flex:1"
                               :value="getResponsiveField(selected, 'content.sbStyle.buttonSize') || 1"
                               @input="setResponsiveField(selected, 'content.sbStyle.buttonSize', +$event.target.value)">
                        <input type="number" class="pb-input" min="0.5" max="3" step="0.05" placeholder="1"
                               :value="getResponsiveField(selected, 'content.sbStyle.buttonSize') ?? ''"
                               @input="setResponsiveField(selected, 'content.sbStyle.buttonSize', $event.target.value === '' ? '' : +$event.target.value)"
                               style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>
                <template x-if="selected.content.view !== 'text'">
                    @include($fx . '_size_field', ['path' => 'content.sbStyle.iconSize', 'label' => 'اندازه‌ی آیکون', 'responsive' => true, 'units' => ['em', 'px', 'rem']])
                </template>
                @include($fx . '_size_field', ['path' => 'content.sbStyle.buttonHeight', 'label' => 'ارتفاع دکمه', 'responsive' => true, 'units' => ['em', 'px', 'rem']])
                <template x-if="['framed', 'boxed'].includes(selected.content.skin)">
                    @include($fx . '_size_field', ['path' => 'content.sbStyle.borderWidth', 'label' => 'ضخامت حاشیه', 'responsive' => true, 'units' => ['px'], 'max' => 10])
                </template>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.sbStyle.colorSource', 'label' => 'رنگ', 'width' => $sbW, 'options' => ['official' => 'رنگ رسمی', 'custom' => 'سفارشی']])
                <template x-if="selected.content.sbStyle.colorSource === 'custom'">
                    <div>
                        <div class="pb-state-tabs" style="margin-top:8px">
                            <button type="button" :class="{active: (stateTab.sbColor||'normal')==='normal'}" @click="stateTab.sbColor='normal'">عادی</button>
                            <button type="button" :class="{active: stateTab.sbColor==='hover'}" @click="stateTab.sbColor='hover'">هاور</button>
                        </div>
                        <template x-if="(stateTab.sbColor||'normal')==='normal'">
                            <div>
                                @include($fx . '_color_field', ['path' => 'content.sbStyle.primaryColor', 'label' => 'رنگ اصلی'])
                                @include($fx . '_color_field', ['path' => 'content.sbStyle.secondaryColor', 'label' => 'رنگ ثانویه'])
                            </div>
                        </template>
                        <template x-if="stateTab.sbColor==='hover'">
                            <div>
                                @include($fx . '_color_field', ['path' => 'content.sbStyle.primaryColorHover', 'label' => 'رنگ اصلی'])
                                @include($fx . '_color_field', ['path' => 'content.sbStyle.secondaryColorHover', 'label' => 'رنگ ثانویه'])
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="selected.content.view !== 'icon' && !(selected.content.view === 'icon-text' && selected.content.showLabel === false)">
                    <div>
                        @include($fx . '_typography_field', ['path' => 'content.sbStyle.typography'])
                        @include($fx . '_size_field', ['path' => 'content.sbStyle.textPadding', 'label' => 'فاصله‌ی افقی متن', 'responsive' => true, 'units' => ['em', 'px', 'rem']])
                    </div>
                </template>
            </div>
        </template>
    </div>
@endif
</template>
