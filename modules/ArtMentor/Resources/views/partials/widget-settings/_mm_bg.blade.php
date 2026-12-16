{{--
    «نوع پس‌زمینه» (کلاسیک = رنگ، یا گرادیان) برای کلیدهای content.mmStyle ویجت «منو» (۲۰۲۶-۱۲-۰۹) — مثل کنترل المنتور:
    دو دکمه‌ی آیکونی؛ کلیک دوباره روی دکمه‌ی فعال ⇒ بدون پس‌زمینه. رندر: Support\MegaMenuWidget::bgCss.
      $p — دات‌پث شیء {type, color, color2, loc, loc2, gType, angle} نسبت به selected (مثلاً 'content.mmStyle.itemBg')
--}}
@php($fx = 'artmentor::partials.widget-settings.')
<div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
    <label class="pb-label" style="margin:0;white-space:nowrap">نوع پس‌زمینه</label>
    <div class="pb-btn-group pb-btn-group-icons">
        <button type="button" :class="{active: selected.{{ $p }}.type === 'classic'}" title="کلاسیک"
                @click="selected.{{ $p }}.type = selected.{{ $p }}.type === 'classic' ? '' : 'classic'"><i class="ti ti-brush" aria-hidden="true"></i></button>
        <button type="button" :class="{active: selected.{{ $p }}.type === 'gradient'}" title="گرادیان"
                @click="selected.{{ $p }}.type = selected.{{ $p }}.type === 'gradient' ? '' : 'gradient'"><i class="ti ti-circle-half-2" aria-hidden="true"></i></button>
    </div>
</div>
<template x-if="selected.{{ $p }}.type === 'classic'">
    <div>@include($fx . '_color_field', ['path' => $p . '.color', 'label' => 'رنگ'])</div>
</template>
<template x-if="selected.{{ $p }}.type === 'gradient'">
    <div>
        @include($fx . '_color_field', ['path' => $p . '.color', 'label' => 'رنگ'])
        @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.loc', 'label' => 'مکان (٪)', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
        @include($fx . '_color_field', ['path' => $p . '.color2', 'label' => 'رنگ دوم'])
        @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.loc2', 'label' => 'مکان (٪)', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
        @include($fx . '_fx_row', ['type' => 'select', 'path' => $p . '.gType', 'label' => 'نوع', 'width' => '150px', 'options' => ['linear' => 'خطی', 'radial' => 'دایره‌ای']])
        <template x-if="(selected.{{ $p }}.gType || 'linear') === 'linear'">
            @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.angle', 'label' => 'زاویه (درجه)', 'min' => 0, 'max' => 360, 'step' => 1, 'width' => '80px'])
        </template>
    </div>
</template>
