{{--
    فیلد «تایپوگرافی» قابل‌استفاده‌ی مجدد — عیناً الگوی اثبات‌شده‌ی
    heading/richtext (فونت/وزن/تغییرشکل/استایل/دکوراسیون/سایز/ارتفاع‌خط/
    فاصله‌حروف/فاصله‌کلمات، با آیکون پنسیل برای باز/بسته کردن).

    این پارشیال عمداً عمومیه (نه فقط برای price-table) — طبق قانون ۴.۷
    RULES.md هر ویجت بعدی هم که جدا بشه، به‌جای کپی‌کردن این ~۹۰ خط، فقط
    یک include با path متفاوت می‌زنه.

    ورودی الزامی: $path — دات‌پث کامل نسبت به selected (مثلاً
    'content.style.header.titleTypography')؛ شیء مقصد باید از قبل یک
    کلید boolean به اسم `_open` داشته باشه (برای حالت باز/بسته‌ی پنسیل).

    استفاده از getResponsiveField/setResponsiveField برای فیلدهای واحددار
    (سایز/ارتفاع‌خط/فاصله‌حروف/فاصله‌کلمات) — طبق قانون ۲.۱، این‌ها واقعاً
    ریسپانسیو می‌شن (breakpoint-aware)، نه فقط ظاهری.
--}}
<div class="pb-field">
    <div class="pb-row" style="justify-content:space-between;align-items:center">
        <label class="pb-label" style="margin:0">تایپوگرافی</label>
        <button type="button" class="pb-link-btn" :class="{active: getResponsiveField(selected, '{{ $path }}')._open}"
                @click="getResponsiveField(selected, '{{ $path }}')._open = !getResponsiveField(selected, '{{ $path }}')._open"
                title="ویرایش تایپوگرافی">
            <i class="mdi mdi-circle-edit-outline" aria-hidden="true"></i>
        </button>
    </div>
</div>
<template x-if="getResponsiveField(selected, '{{ $path }}')._open">
    <div style="margin-top:8px;padding:10px;background:#f8fafc;border-radius:6px">
        <div class="pb-field">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <label class="pb-label" style="margin:0">انتخاب فونت</label>
                <select class="pb-input pb-select" style="width:160px" x-model="getResponsiveField(selected, '{{ $path }}').fontFamily" @change="setResponsiveField(selected, '{{ $path }}.fontFamily', $event.target.value)">
                    <option value="" x-text="FONT_FAMILIES[0].label"></option>
                    <template x-for="fm in FONT_FAMILIES.filter(fm => fm.value !== '')" :key="fm.value">
                        <option :value="fm.value" x-text="fm.label"></option>
                    </template>
                </select>
            </div>
        </div>
        <div class="pb-field">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <label class="pb-label" style="margin:0">وزن فونت</label>
                <select class="pb-input pb-select" style="width:140px" :value="getResponsiveField(selected, '{{ $path }}').fontWeight" @change="setResponsiveField(selected, '{{ $path }}.fontWeight', +$event.target.value)">
                    <option value="">پیش‌فرض</option>
                    <option value="100">نازک (Thin)</option>
                    <option value="300">سبک (Light)</option>
                    <option value="400">معمولی</option>
                    <option value="500">متوسط</option>
                    <option value="600">نیمه‌ضخیم</option>
                    <option value="700">ضخیم</option>
                    <option value="800">خیلی‌ضخیم</option>
                    <option value="900">سیاه</option>
                </select>
            </div>
        </div>
        <div class="pb-field">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <label class="pb-label" style="margin:0">تغییر شکل</label>
                <select class="pb-input pb-select" style="width:140px" x-model="getResponsiveField(selected, '{{ $path }}').textTransform" @change="setResponsiveField(selected, '{{ $path }}.textTransform', $event.target.value)">
                    <option value="">پیش‌فرض</option>
                    <option value="uppercase">بزرگ (UPPERCASE)</option>
                    <option value="lowercase">کوچک (lowercase)</option>
                    <option value="capitalize">حرف اول بزرگ</option>
                </select>
            </div>
        </div>
        <div class="pb-field">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <label class="pb-label" style="margin:0">استایل</label>
                <select class="pb-input pb-select" style="width:140px" x-model="getResponsiveField(selected, '{{ $path }}').fontStyle" @change="setResponsiveField(selected, '{{ $path }}.fontStyle', $event.target.value)">
                    <option value="">پیش‌فرض</option>
                    <option value="italic">کج (Italic)</option>
                    <option value="oblique">مورب (Oblique)</option>
                </select>
            </div>
        </div>
        <div class="pb-field">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <label class="pb-label" style="margin:0">دکوراسیون</label>
                <select class="pb-input pb-select" style="width:140px" x-model="getResponsiveField(selected, '{{ $path }}').textDecoration" @change="setResponsiveField(selected, '{{ $path }}.textDecoration', $event.target.value)">
                    <option value="">پیش‌فرض</option>
                    <option value="underline">زیرخط</option>
                    <option value="overline">روخط</option>
                    <option value="line-through">خط‌خورده</option>
                </select>
            </div>
        </div>

        @foreach ([['سایز', 'fontSize', 0, 200, 1], ['ارتفاع خط', 'lineHeight', 0, 100, 0.1], ['فاصله حروف', 'letterSpacing', -20, 50, 0.1], ['فاصله کلمات', 'wordSpacing', -20, 50, 0.1]] as [$flabel, $fkey, $fmin, $fmax, $fstep])
            <div class="pb-field">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                    <div style="display:flex;align-items:center;gap:4px">
                        <label class="pb-label" style="margin:0">{{ $flabel }}</label>
                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                <i :class="activeBreakpoint === 'desktop' ? 'ti ti-device-desktop' : activeBreakpoint === 'tablet' ? 'ti ti-device-ipad-horizontal' : 'ti ti-device-mobile'" aria-hidden="true"></i>
                            </button>
                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="ti ti-device-desktop"></i></button>
                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="ti ti-device-ipad-horizontal"></i></button>
                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="ti ti-device-mobile"></i></button>
                            </div>
                        </div>
                    </div>
                    <select class="pb-input pb-select pb-unit-select"
                            :value="getResponsiveField(selected, '{{ $path }}.{{ $fkey }}').unit"
                            @change="setResponsiveField(selected, '{{ $path }}.{{ $fkey }}', {value: getResponsiveField(selected, '{{ $path }}.{{ $fkey }}').value, unit: $event.target.value})"
                            style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                        <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                    </select>
                </div>
                <div style="display:flex;align-items:center;gap:6px">
                    <input type="range" class="pb-slider" min="{{ $fmin }}" max="{{ $fmax }}" step="{{ $fstep }}"
                           :value="getResponsiveField(selected, '{{ $path }}.{{ $fkey }}').value || 0"
                           @input="setResponsiveField(selected, '{{ $path }}.{{ $fkey }}', {value: +$event.target.value, unit: getResponsiveField(selected, '{{ $path }}.{{ $fkey }}').unit})"
                           style="flex:1">
                    <input type="number" class="pb-input" step="{{ $fstep }}"
                           :value="getResponsiveField(selected, '{{ $path }}.{{ $fkey }}').value"
                           @input="setResponsiveField(selected, '{{ $path }}.{{ $fkey }}', {value: $event.target.value === '' ? '' : +$event.target.value, unit: getResponsiveField(selected, '{{ $path }}.{{ $fkey }}').unit})"
                           style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                </div>
            </div>
        @endforeach
    </div>
</template>
