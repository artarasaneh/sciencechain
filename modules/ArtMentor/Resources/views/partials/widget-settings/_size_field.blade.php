{{--
    فیلد اندازه‌ی عدد+اسلایدر — الگوی دوخطیِ ثابت قانون ۲.۱ RULES.md (خط اول: لیبل + آیکون ریسپانسیو + واحد؛
    خط دوم: اسلایدر تمام‌عرض + باکس عدد). مقدار همیشه {value, unit}؛ value خالی = پیش‌فرض ویجت.
      $path       — دات‌پث نسبت به selected (مثلاً 'content.prStyle.starSize')
      $label      — متن لیبل
      $units      — اختیاری، واحدها (پیش‌فرض ['px','em','rem'])
      $max        — اختیاری، بیشینه‌ی اسلایدر برای px (پیش‌فرض 100؛ ٪ همیشه ۱۰۰؛ em/rem ۱۰)
      $responsive — اختیاری، true ⇒ per-breakpoint (کلیدهای _tablet/_mobile)؛ پیش‌فرض false
--}}
@php
    $sfUnits = $units ?? ['px', 'em', 'rem'];
    $sfMax = $max ?? 100;
    $sfResp = !empty($responsive);
    // خواندن/نوشتن: ریسپانسیو از getResponsiveField، وگرنه مستقیم
    $sfGet = $sfResp ? "getResponsiveField(selected, '{$path}')" : "selected.{$path}";
    $sfSet = fn (string $expr) => $sfResp ? "setResponsiveField(selected, '{$path}', {$expr})" : "selected.{$path} = {$expr}";
@endphp
<div class="pb-field">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
        <div style="display:flex;align-items:center;gap:4px">
            <label class="pb-label" style="margin:0">{{ $label }}</label>
            @if ($sfResp) @include('artmentor::partials.widget-settings._bp_switch') @endif
        </div>
        <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                :value="({{ $sfGet }} || {}).unit || 'px'"
                @change="{{ $sfSet("{value: ({$sfGet} || {}).value ?? '', unit: \$event.target.value}") }}">
            @foreach ($sfUnits as $u)<option>{{ $u }}</option>@endforeach
        </select>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        <input type="range" class="pb-slider" min="0" style="flex:1"
               :max="(({{ $sfGet }} || {}).unit || 'px') === 'px' ? {{ $sfMax }} : ((({{ $sfGet }} || {}).unit === '%') ? 100 : 10)" :step="['px', '%'].includes(({{ $sfGet }} || {}).unit || 'px') ? 1 : 0.1"
               :value="({{ $sfGet }} || {}).value || 0"
               @input="{{ $sfSet("{value: +\$event.target.value, unit: ({$sfGet} || {}).unit || 'px'}") }}">
        <input type="number" class="pb-input" min="0" step="0.1"
               :value="({{ $sfGet }} || {}).value ?? ''"
               @input="{{ $sfSet("{value: \$event.target.value === '' ? '' : +\$event.target.value, unit: ({$sfGet} || {}).unit || 'px'}") }}"
               style="width:56px;padding:2px 4px;font-size:11px;height:24px">
    </div>
</div>
