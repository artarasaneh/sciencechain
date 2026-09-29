{{--
    باکس رنگ اختیاری قابل‌استفاده‌ی مجدد — الگوی شطرنجی+خط قرمز طبق قانون
    ۲.۴ RULES.md (بدون آیکون کره‌زمین/GSE — طبق درخواست صریح کاربر برای
    این ویجت). رنگ فیلد اندازه‌ای/فاصله‌ای نیست، پس آیکون ریسپانسیو
    نمی‌گیره (قانون ۲.۱).

    ورودی‌های الزامی:
      $path  — دات‌پث نسبت به selected (مثلاً 'content.style.header.titleColor')
      $label — متن لیبل (مثلاً «رنگ»)
--}}
<div class="pb-field">
    <div class="pb-row" style="justify-content:space-between;align-items:center">
        <label class="pb-label" style="margin:0">{{ $label }}</label>
        <button type="button" class="pb-color-preview" :style="selected.{{ $path }} ? `background-color:${selected.{{ $path }}};background-image:none` : 'background-color:transparent'" @click.stop="openColorPicker($event, ()=>selected.{{ $path }}, v=>selected.{{ $path }}=v)"></button>
    </div>
</div>
