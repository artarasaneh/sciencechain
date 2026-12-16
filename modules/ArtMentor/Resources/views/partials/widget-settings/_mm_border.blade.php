{{--
    «نوع حاشیه» (+ عرض ریسپانسیو چهارضلعی و رنگ) برای کلیدهای content.mmStyle ویجت «منو» (۲۰۲۶-۱۲-۰۹) — گزینه‌ها همان
    فهرست پنل المنتور کاربر. رندر: Support\MegaMenuWidget::borderCss.
      $p — دات‌پث شیء {type, width{…}, color} نسبت به selected (مثلاً 'content.mmStyle.itemBorder')
--}}
@php($fx = 'artmentor::partials.widget-settings.')
@include($fx . '_fx_row', ['type' => 'select', 'path' => $p . '.type', 'label' => 'نوع حاشیه', 'width' => '150px', 'options' => \Modules\ArtMentor\Support\MegaMenuWidget::labels()['border']])
<template x-if="['solid', 'double', 'dotted', 'dashed', 'groove'].includes(selected.{{ $p }}.type)">
    <div>
        @include($fx . '_spacing_field', ['path' => $p . '.width', 'label' => 'عرض', 'units' => ['px', 'em', 'rem', 'vw']])
        @include($fx . '_color_field', ['path' => $p . '.color', 'label' => 'رنگ'])
    </div>
</template>
