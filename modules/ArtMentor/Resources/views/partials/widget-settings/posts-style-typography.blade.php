{{--
    پنل تایپوگرافیِ قابل‌استفاده‌ی مجدد برای تب استایل ویجت «نوشته‌ها» —
    عیناً کپی فیلدهای تایپوگرافی «دکمه»ی ویجت «سبد خرید» (cartButtonStyle)،
    فقط با مسیر دیتای پارامتری. $target یک رشته‌ی مسیر Alpine (مثل
    "selected.content.postsStyle.metaTypography") است که با {!! !!} مستقیم
    توی خودِ expression جاگذاری می‌شه — این فایل همیشه از یک <template x-if>
    صدا زده می‌شه، پس $target همیشه معتبره وقتی رندر می‌شه.
--}}
<div style="margin-top:8px;padding:10px;background:#f8fafc;border-radius:6px">
    <div class="pb-field">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0">انتخاب فونت</label>
            <select class="pb-input pb-select" style="width:150px" x-model="{!! $target !!}.fontFamily">
                <option value="" x-text="FONT_FAMILIES[0].label"></option>
                <template x-for="f in FONT_FAMILIES.filter(f => f.value !== '')" :key="f.value">
                    <option :value="f.value" x-text="f.label"></option>
                </template>
            </select>
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0">وزن فونت</label>
            <select class="pb-input pb-select" style="width:140px" x-model="{!! $target !!}.fontWeight">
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
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0">تغییر شکل</label>
            <select class="pb-input pb-select" style="width:140px" x-model="{!! $target !!}.textTransform">
                <option value="">پیش‌فرض</option>
                <option value="uppercase">بزرگ (UPPERCASE)</option>
                <option value="lowercase">کوچک (lowercase)</option>
                <option value="capitalize">حرف اول بزرگ</option>
            </select>
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0">استایل</label>
            <select class="pb-input pb-select" style="width:140px" x-model="{!! $target !!}.fontStyle">
                <option value="">پیش‌فرض</option>
                <option value="italic">کج (Italic)</option>
                <option value="oblique">مورب (Oblique)</option>
            </select>
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0">دکوراسیون</label>
            <select class="pb-input pb-select" style="width:140px" x-model="{!! $target !!}.textDecoration">
                <option value="">پیش‌فرض</option>
                <option value="underline">زیرخط</option>
                <option value="overline">روخط</option>
                <option value="line-through">خط‌خورده</option>
            </select>
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
            <label class="pb-label" style="margin:0">سایز</label>
            <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                    x-model="{!! $target !!}.fontSize.unit">
                <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <input type="range" class="pb-slider" min="0" max="60" style="flex:1"
                   :value="{!! $target !!}.fontSize.value || 0"
                   @input="{!! $target !!}.fontSize.value = +$event.target.value">
            <input type="number" class="pb-input" min="0" style="width:56px;padding:2px 4px;font-size:11px;height:24px"
                   :value="{!! $target !!}.fontSize.value"
                   @input="{!! $target !!}.fontSize.value = $event.target.value === '' ? '' : +$event.target.value">
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
            <label class="pb-label" style="margin:0">ارتفاع خط</label>
            <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                    x-model="{!! $target !!}.lineHeight.unit">
                <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <input type="range" class="pb-slider" min="0" :max="{!! $target !!}.lineHeight.unit === 'em' ? 5 : 100" :step="{!! $target !!}.lineHeight.unit === 'em' ? 0.1 : 1" style="flex:1"
                   :value="{!! $target !!}.lineHeight.value || 0"
                   @input="{!! $target !!}.lineHeight.value = +$event.target.value">
            <input type="number" class="pb-input" step="0.1" style="width:56px;padding:2px 4px;font-size:11px;height:24px"
                   :value="{!! $target !!}.lineHeight.value"
                   @input="{!! $target !!}.lineHeight.value = $event.target.value === '' ? '' : +$event.target.value">
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
            <label class="pb-label" style="margin:0">فاصله حروف</label>
            <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                    x-model="{!! $target !!}.letterSpacing.unit">
                <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <input type="range" class="pb-slider" min="-20" :max="{!! $target !!}.letterSpacing.unit === 'em' ? 5 : 50" :step="{!! $target !!}.letterSpacing.unit === 'em' ? 0.1 : 1" style="flex:1"
                   :value="{!! $target !!}.letterSpacing.value || 0"
                   @input="{!! $target !!}.letterSpacing.value = +$event.target.value">
            <input type="number" class="pb-input" step="0.1" style="width:56px;padding:2px 4px;font-size:11px;height:24px"
                   :value="{!! $target !!}.letterSpacing.value"
                   @input="{!! $target !!}.letterSpacing.value = $event.target.value === '' ? '' : +$event.target.value">
        </div>
    </div>
    <div class="pb-field" style="margin-top:8px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
            <label class="pb-label" style="margin:0">فاصله کلمات</label>
            <select class="pb-input pb-select pb-unit-select" style="width:auto;padding:2px 4px;font-size:11px;height:24px"
                    x-model="{!! $target !!}.wordSpacing.unit">
                <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <input type="range" class="pb-slider" min="-20" :max="{!! $target !!}.wordSpacing.unit === 'em' ? 5 : 50" :step="{!! $target !!}.wordSpacing.unit === 'em' ? 0.1 : 1" style="flex:1"
                   :value="{!! $target !!}.wordSpacing.value || 0"
                   @input="{!! $target !!}.wordSpacing.value = +$event.target.value">
            <input type="number" class="pb-input" step="0.1" style="width:56px;padding:2px 4px;font-size:11px;height:24px"
                   :value="{!! $target !!}.wordSpacing.value"
                   @input="{!! $target !!}.wordSpacing.value = $event.target.value === '' ? '' : +$event.target.value">
        </div>
    </div>
</div>
