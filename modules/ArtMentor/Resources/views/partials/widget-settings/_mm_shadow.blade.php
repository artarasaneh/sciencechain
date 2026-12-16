{{--
    «سایه جعبه» / «سایه» (متن) برای کلیدهای content.mmStyle ویجت «منو» (۲۰۲۶-۱۲-۰۹) — مداد ⇒ سایه روشن و تنظیماتش زیر همان
    خط (معادل پنجره‌ی شناور المنتور)؛ ⟲ ⇒ بدون سایه. رندر: Support\MegaMenuWidget::shadowCss / textShadowCss.
      $p     — دات‌پث شیء {enabled, color, x, y, blur[, spread, inset]} نسبت به selected
      $text  — اختیاری؛ true ⇒ سایه‌ی متن (بی «گسترش»/«موقعیت»، لیبل «سایه»)
      $shadowLabel — اختیاری؛ لیبل دیگر (مثلاً «سایه متن» در «فیلتر طبقه‌بندی»، ۲۰۲۶-۱۲-۰۹)
--}}
@php
    $fx = 'artmentor::partials.widget-settings.';
    $isText = !empty($text);
    $lbl = $shadowLabel ?? ($isText ? 'سایه' : 'سایه جعبه');
@endphp
<div x-data="{ shOpen: false }">
    <div class="pb-field">
        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
            <label class="pb-label" style="margin:0">{{ $lbl }}</label>
            <span style="display:flex;align-items:center;gap:4px">
                <template x-if="selected.{{ $p }}.enabled">
                    <button type="button" class="pb-nested-item__btn" title="بدون {{ $lbl }}" @click="selected.{{ $p }}.enabled = false; shOpen = false"><i class="ti ti-rotate" aria-hidden="true"></i></button>
                </template>
                <button type="button" class="pb-link-action__btn" :class="{ 'is-set': selected.{{ $p }}.enabled }" title="ویرایش {{ $lbl }}" @click="shOpen = !shOpen; if (shOpen) selected.{{ $p }}.enabled = true"><i class="ti ti-pencil" aria-hidden="true"></i></button>
            </span>
        </div>
    </div>
    <div x-show="shOpen" x-cloak class="pb-oc-pop">
        @include($fx . '_color_field', ['path' => $p . '.color', 'label' => 'رنگ'])
        @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.x', 'label' => 'افقی', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
        @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.y', 'label' => 'عمودی', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
        @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.blur', 'label' => 'محو شدن', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
        @unless ($isText)
            @include($fx . '_fx_row', ['type' => 'number', 'path' => $p . '.spread', 'label' => 'گسترش', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
            <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                <label class="pb-label" style="margin:0">موقعیت</label>
                <div class="pb-btn-group">
                    <button type="button" :class="{active: !selected.{{ $p }}.inset}" @click="selected.{{ $p }}.inset = false; selected.{{ $p }}.enabled = true">بیرونی</button>
                    <button type="button" :class="{active: !!selected.{{ $p }}.inset}" @click="selected.{{ $p }}.inset = true; selected.{{ $p }}.enabled = true">داخلی</button>
                </div>
            </div>
        @endunless
    </div>
</div>
