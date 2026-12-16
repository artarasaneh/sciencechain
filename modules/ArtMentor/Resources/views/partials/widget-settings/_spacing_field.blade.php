{{--
    فیلد «فاصله»ی ۴طرفه‌ی قابل‌استفاده‌ی مجدد (padding/margin) — لیبل +
    آیکون ریسپانسیو + دراپ‌داون واحد در خط اول، گرید ۴خانه‌ای (بالا/راست/
    پایین/چپ) + دکمه‌ی اتصال/جدا در خط دوم — طبق قانون ۲.۱ RULES.md.

    ورودی‌های الزامی:
      $path  — دات‌پث کامل نسبت به selected (مثلاً
               'content.style.header.padding')؛ شیء مقصد باید شکل
               {top,right,bottom,left,unit,linked} داشته باشه.
      $label — متن لیبل (مثلاً «فاصله داخلی»)
    اختیاری:
      $keys  — نام چهار کلید به ترتیب بالا/راست/پایین/چپ (پیش‌فرض top/right/bottom/left)؛ مثلاً
               ['tl','tr','br','bl'] برای «حاشیه گرد» که داده‌اش شکل گوشه‌ها را دارد (پنل کناری، ۲۰۲۶-۱۲-۰۹)
      $units — واحدهای دراپ‌داون (پیش‌فرض px، %، em، rem) — فقط واحدهایی که رندرر واقعاً می‌پذیرد
--}}
@php
    [$k1, $k2, $k3, $k4] = $keys ?? ['top', 'right', 'bottom', 'left'];
@endphp
<div class="pb-field">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
        <div style="display:flex;align-items:center;gap:4px">
            <label class="pb-label" style="margin:0">{{ $label }}</label>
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
                :value="getResponsiveField(selected, '{{ $path }}').unit"
                @change="setResponsiveField(selected, '{{ $path }}', {...getResponsiveField(selected, '{{ $path }}'), unit: $event.target.value})"
                style="width:auto;padding:2px 4px;font-size:11px;height:24px">
            @foreach ($units ?? ['px', '%', 'em', 'rem'] as $u)<option>{{ $u }}</option>@endforeach
        </select>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        <div class="pb-4-grid" style="flex:1">
            @foreach ([['بالا',$k1],['راست',$k2],['پایین',$k3],['چپ',$k4]] as [$sideLabel, $sideKey])
                <input type="number" class="pb-input" title="{{ $sideLabel }}"
                       :value="getResponsiveField(selected, '{{ $path }}').{{ $sideKey }}"
                       @input="const cur=getResponsiveField(selected, '{{ $path }}'); const v=$event.target.value===''?'':+$event.target.value;
                               const upd = cur.linked ? {...cur, {{ $k1 }}:v, {{ $k2 }}:v, {{ $k3 }}:v, {{ $k4 }}:v} : {...cur, {{ $sideKey }}: v};
                               setResponsiveField(selected, '{{ $path }}', upd)">
            @endforeach
        </div>
        <button type="button" class="pb-link-btn" :class="{active: getResponsiveField(selected, '{{ $path }}').linked}"
                @click="const cur=getResponsiveField(selected, '{{ $path }}'); setResponsiveField(selected, '{{ $path }}', {...cur, linked: !cur.linked})"
                :title="linkTooltip(getResponsiveField(selected, '{{ $path }}').linked)">
            <i class="mdi mdi-vector-link" aria-hidden="true"></i>
        </button>
    </div>
    <div class="pb-4-grid-labels">
        <span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span>
    </div>
</div>
