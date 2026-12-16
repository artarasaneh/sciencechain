{{--
    فیلد «تراز» — قالب رسمی ۳.۴ RULES.md (همان تب استایل «متن»): لیبل راست، آیکون ریسپانسیو، چهار دکمه‌ی
    راست/وسط/چپ/کشیده در انتهای چپ خط؛ کلیک دوم روی دکمه‌ی فعال خاموشش می‌کند (۳.۳). مقدار: '' | right | center |
    left | justify، ریسپانسیو با getResponsiveField/setResponsiveField.
      $path  — دات‌پث نسبت به selected (مثلاً 'content.align')
      $label — اختیاری، پیش‌فرض «تراز»
      $justifyTitle — اختیاری، عنوان دکمه‌ی چهارم (پیش‌فرض «کشیده»)
--}}
<div class="pb-field">
    <div style="display:flex;align-items:center;justify-content:space-between">
        <div style="display:flex;align-items:center;gap:4px">
            <label class="pb-label" style="margin:0">{{ $label ?? 'تراز' }}</label>
            @include('artmentor::partials.widget-settings._bp_switch')
        </div>
        <div class="pb-btn-group pb-btn-group-icons">
            @foreach ([['right', 'راست', 'right'], ['center', 'وسط', 'center'], ['left', 'چپ', 'left'], ['justify', $justifyTitle ?? 'کشیده', 'justify']] as [$av, $at, $ai])
                <button type="button" :class="{active: (getResponsiveField(selected,'{{ $path }}')||'')==='{{ $av }}'}" @click="setResponsiveField(selected,'{{ $path }}',(getResponsiveField(selected,'{{ $path }}')||'')==='{{ $av }}' ? '' : '{{ $av }}')" title="{{ $at }}"><i class="mdi mdi-format-align-{{ $ai }}" aria-hidden="true"></i></button>
            @endforeach
        </div>
    </div>
</div>
