{{--
    یک فیلد تک‌خطی (قانون ۲.۱: لیبل راست، کنترل در امتداد همان خط چپ) برای پنل
    ویجت‌های «جلوه‌های تعاملی». ورودی‌ها:
      $type    — number | text | toggle | select
      $path    — دات‌پث نسبت به selected (مثلاً 'content.frames')
      $label   — متن لیبل
      $options — (فقط select) آرایه‌ی value => label
      $min/$max/$step — (فقط number، اختیاری)
      $width   — عرض کنترل (پیش‌فرض 120px؛ text پیش‌فرض 170px) — ثابت (flex:none): لیبل بلند کوتاه می‌شود، نه کنترل
      $placeholder — (text/number، اختیاری) متن کم‌رنگ وقتی خالی است (مثلاً مقدار پیش‌فرض رندرر یا واحد)
--}}
@php($w = $width ?? (($type ?? '') === 'text' ? '170px' : '120px'))
<div class="pb-field">
    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
        <label class="pb-label" style="margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $label }}">{{ $label }}</label>
        @if ($type === 'toggle')
            <label class="pb-toggle"><input type="checkbox" x-model="selected.{{ $path }}"><span class="pb-toggle-slider"></span></label>
        @elseif ($type === 'select')
            <select class="pb-input" x-model="selected.{{ $path }}" style="width:{{ $w }};flex:none">
                @foreach ($options as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
        @elseif ($type === 'number')
            <input type="number" class="pb-input" x-model.number="selected.{{ $path }}" style="width:{{ $w }};flex:none" @isset($min) min="{{ $min }}" @endisset @isset($max) max="{{ $max }}" @endisset @isset($step) step="{{ $step }}" @endisset @isset($placeholder) placeholder="{{ $placeholder }}" @endisset>
        @else
            <input type="text" class="pb-input" x-model="selected.{{ $path }}" style="width:{{ $w }};flex:none" dir="auto" @isset($placeholder) placeholder="{{ $placeholder }}" @endisset>
        @endif
    </div>
</div>
